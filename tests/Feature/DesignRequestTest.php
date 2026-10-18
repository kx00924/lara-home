<?php

namespace Tests\Feature;

use App\Models\DesignRequest;
use App\Models\FloorPlan;
use App\Models\RequestOptionGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DesignRequestTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret123', 'role' => 'admin']);
    }

    private function customer(string $email = 'c@example.com'): User
    {
        return User::create(['name' => 'Mina', 'email' => $email, 'password' => 'secret123']);
    }

    private function submit(User $customer, array $extra = [])
    {
        $budget = RequestOptionGroup::where('name', 'Budget')->first();
        $style = RequestOptionGroup::where('name', 'Preferred style')->first();

        return $this->actingAs($customer)->post(route('requests.store'), $extra + [
            'contact_id' => 'wechat: mina88',
            'floor_plan_id' => FloorPlan::where('slug', '2-bedroom')->value('id'),
            'area_sqm' => 96,
            'notes' => 'Keep the oak table.',
            'options' => [$budget->id => $budget->options[1]->id, $style->id => $style->options[0]->id],
            'photos' => [UploadedFile::fake()->image('living.jpg', 1200, 800), UploadedFile::fake()->image('kitchen.jpg')],
            'furniture' => UploadedFile::fake()->image('layout.png'),
            'requirement_images' => [UploadedFile::fake()->image('inspo.jpg')],
        ]);
    }

    public function test_customer_places_a_custom_order_with_photos_options_and_a_running_number(): void
    {
        Storage::fake('local');
        $customer = $this->customer();

        $this->get(route('requests.create'))->assertRedirect(route('login', ['next' => route('requests.create')]));
        $this->actingAs($customer)->get(route('requests.create'))->assertOk()->assertSee('Custom design order')->assertSee('Budget')->assertSee('Colour mood')->assertSee('This will be your order #1.');
        $this->actingAs($customer)->post(route('requests.store'), ['contact_id' => 'x'])->assertSessionHasErrors('photos');

        $this->submit($customer)->assertRedirect()->assertSessionHas('success', 'Your order #1 has been sent. We will get back to you at wechat: mina88.');
        $order = DesignRequest::firstOrFail();
        $this->assertSame([1, 'new', 96, 'wechat: mina88'], [$order->number, $order->status, $order->area_sqm, $order->contact_id]);
        $this->assertSame(['furniture' => 1, 'photo' => 2, 'requirement' => 1], $order->files->countBy('kind')->sortKeys()->all());
        foreach ($order->files as $file) {
            Storage::disk('local')->assertExists($file->path);
        }
        $this->assertSame(['Budget' => '$5,000 – $15,000', 'Preferred style' => 'Japandi'], $order->chosenOptions());

        $this->submit($customer, ['contact_id' => 'second'])->assertRedirect();
        $this->assertSame(2, DesignRequest::where('user_id', $customer->id)->max('number'));
        $other = $this->customer('o@example.com');
        $this->submit($other)->assertRedirect();
        $this->assertSame(1, DesignRequest::where('user_id', $other->id)->value('number'), 'numbers run per customer');

        $this->actingAs($customer)->get(route('requests.show', $order))->assertOk()->assertSee('Order #1')->assertSee('Keep the oak table.')->assertSee('Japandi')->assertSee('Our designers are working on it');
        $this->actingAs($customer)->get(route('requests.file', [$order, $order->files->first()]))->assertOk();
        $this->actingAs($other)->get(route('requests.show', $order))->assertForbidden();
        $this->actingAs($other)->get(route('requests.file', [$order, $order->files->first()]))->assertForbidden();
        $this->actingAs($customer)->get(route('dashboard', ['tab' => 'requests']))->assertOk()->assertSee('Order #2')->assertSee('2 custom orders in total');
    }

    public function test_admin_reviews_an_order_and_posts_the_result_the_customer_can_see(): void
    {
        Storage::fake('local');
        $customer = $this->customer();
        $this->submit($customer);
        $order = DesignRequest::firstOrFail();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.requests.index'))->assertOk()->assertSee('wechat: mina88')->assertSee('Mina')->assertSee('2 bedroom');
        $this->actingAs($admin)->get(route('admin.requests.index', ['q' => 'oak']))->assertOk()->assertSee('wechat: mina88');
        $this->actingAs($admin)->get(route('admin.requests.show', $order))->assertOk()->assertSee('Keep the oak table.')->assertSee('Photos of the home')->assertSee("customer's order #1 of 1", false);

        $this->actingAs($admin)->put(route('admin.requests.update', $order), [
            'status' => 'completed', 'result_note' => 'Here is your Japandi living room.',
            'result_files' => [UploadedFile::fake()->image('render-1.jpg'), UploadedFile::fake()->create('plan.pdf', 50, 'application/pdf')],
        ])->assertRedirect(route('admin.requests.show', $order))->assertSessionHas('success', 'Order updated.');
        $order->refresh();
        $this->assertSame('completed', $order->status);
        $this->assertNotNull($order->completed_at);
        $this->assertSame(2, $order->filesOfKind('result')->count());

        $this->actingAs($customer)->get(route('requests.show', $order))->assertOk()->assertSee('Here is your Japandi living room.')->assertSee('render-1.jpg')->assertSee('plan.pdf')->assertDontSee('Our designers are working on it');
        $this->actingAs($customer)->get(route('dashboard', ['tab' => 'requests']))->assertOk()->assertSee('Completed')->assertSee('See result');

        $resultFile = $order->filesOfKind('result')->first();
        $this->actingAs($admin)->delete(route('admin.requests.files.destroy', [$order, $resultFile]))->assertRedirect();
        Storage::disk('local')->assertMissing($resultFile->path);

        $this->actingAs($admin)->post(route('admin.requests.bulk'), ['action' => 'in_review', 'ids' => [$order->id]])->assertSessionHas('success', '1 custom order(s) marked In review.');
        $this->assertSame('in_review', $order->fresh()->status);
        $this->actingAs($admin)->delete(route('admin.requests.destroy', $order))->assertRedirect(route('admin.requests.index'));
        $this->assertNull(DesignRequest::find($order->id));
    }

    public function test_admin_manages_the_form_fields_and_options(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.request-options.index'))->assertOk()->assertSee('Budget')->assertSee('Under $5,000');

        $this->actingAs($admin)->post(route('admin.request-options.groups.store'), ['name' => 'Pets at home', 'hint' => 'So we pick durable fabrics', 'is_active' => 1])->assertSessionHas('success', 'Field created.');
        $group = RequestOptionGroup::where('name', 'Pets at home')->firstOrFail();
        $this->assertSame(7, $group->sort_order);
        $this->actingAs($admin)->post(route('admin.request-options.options.store', $group), ['name' => 'Yes, a dog'])->assertSessionHas('success', 'Option added.');
        $this->actingAs($admin)->post(route('admin.request-options.options.store', $group), ['name' => 'No pets'])->assertRedirect();
        $option = $group->options()->where('name', 'No pets')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.request-options.options.update', $option), ['name' => 'No pets', 'sort_order' => 1])->assertRedirect();
        $this->assertFalse($option->fresh()->is_active, 'unchecked "on" deactivates the option');

        $customer = $this->customer();
        $this->actingAs($customer)->get(route('requests.create'))->assertOk()->assertSee('Pets at home')->assertSee('Yes, a dog')->assertDontSee('No pets');
        $this->actingAs($customer)->post(route('requests.store'), ['contact_id' => 'x', 'photos' => [UploadedFile::fake()->image('a.jpg')], 'options' => [$group->id => $option->id]])->assertSessionHasErrors("options.{$group->id}");

        $this->actingAs($admin)->put(route('admin.request-options.groups.update', $group), ['name' => 'Pets', 'is_active' => 0])->assertRedirect();
        $this->actingAs($customer)->get(route('requests.create'))->assertOk()->assertDontSee('Pets');
        $this->actingAs($admin)->delete(route('admin.request-options.groups.destroy', $group))->assertSessionHas('success', 'Field deleted.');
        $this->assertNull(RequestOptionGroup::find($group->id));
    }
}
