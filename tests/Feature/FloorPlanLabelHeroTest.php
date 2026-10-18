<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Design;
use App\Models\DesignImage;
use App\Models\FloorPlan;
use App\Models\Label;
use App\Models\MediaCategory;
use App\Models\RequestOptionGroup;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FloorPlanLabelHeroTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret123', 'role' => 'admin']);
    }

    private function design(string $title, array $extra = []): Design
    {
        return Design::create($extra + [
            'title' => $title, 'category_id' => Category::firstOrCreate(['name' => 'Japandi'])->id,
            'room_type_id' => RoomType::firstOrCreate(['name' => 'Living Room'])->id, 'price' => 0, 'published' => true,
        ]);
    }

    public function test_migration_seeds_floor_plans_labels_and_option_groups(): void
    {
        $this->assertSame(['studio', '1-bedroom', '2-bedroom', '3-bedroom', '4-bedroom', 'duplex-two-floors'], FloorPlan::orderBy('sort_order')->pluck('slug')->all());
        $this->assertSame(['new', 'discount', 'trending', 'suggested'], Label::orderBy('sort_order')->pluck('slug')->all());
        foreach (Label::all() as $label) {
            $this->assertFileExists(public_path($label->image), "badge artwork for {$label->name}");
        }
        $this->assertSame(6, RequestOptionGroup::count());
        $this->assertSame(8, MediaCategory::count());
    }

    public function test_admin_manages_floor_plans_and_labels_and_assigns_them_to_a_design(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.floor-plans.index'))->assertOk()->assertSee('Floor plans')->assertSee('2 bedroom');
        $this->actingAs($admin)->post(route('admin.floor-plans.store'), ['name' => 'Penthouse', 'is_active' => 1])->assertRedirect()->assertSessionHas('success', 'Floor plan created.');
        $plan = FloorPlan::where('slug', 'penthouse')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.floor-plans.update', $plan), ['name' => 'Penthouse', 'description' => 'Top floor', 'is_active' => 1])->assertSessionHas('success', 'Floor plan saved.');

        $this->actingAs($admin)->get(route('admin.labels.index'))->assertOk()->assertSee('Image labels')->assertSee('/images/labels/new.svg', false)
            ->assertSee('isNew ?', false)->assertDontSee("editing === 'new'", false); // the label slugged "new" must open as an edit, not a create
        $new = Label::where('slug', 'new')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.labels.update', $new), ['name' => 'New', 'image' => $new->image, 'description' => 'Fresh arrivals', 'is_active' => 1])->assertSessionHas('success', 'Label saved.');
        $this->assertSame('Fresh arrivals', $new->fresh()->description);
        $this->actingAs($admin)->post(route('admin.labels.store'), ['name' => 'Limited'])->assertSessionHasErrors('image', null, 'default', 'labels need badge artwork');
        $this->actingAs($admin)->post(route('admin.labels.store'), ['name' => 'Limited', 'image' => '/images/labels/new.svg', 'is_active' => 1])->assertSessionHas('success', 'Label created.');
        $label = Label::where('slug', 'limited')->firstOrFail();

        $design = $this->design('Loft');
        $this->actingAs($admin)->put(route('admin.designs.update', $design), [
            'title' => 'Loft', 'category_id' => $design->category_id, 'room_type_id' => $design->room_type_id, 'price' => 0, 'published' => 1,
            'floor_plan_id' => $plan->id, 'label_id' => $label->id, 'area_sqm' => 104,
        ])->assertRedirect();
        $design->refresh();
        $this->assertSame([$plan->id, $label->id, 100], [$design->floor_plan_id, $design->label_id, $design->size_bucket]);

        $this->actingAs($admin)->get(route('admin.designs.index'))->assertOk()->assertSee('Limited')->assertSee('Penthouse');
        $this->actingAs($admin)->delete(route('admin.floor-plans.destroy', $plan))->assertSessionHas('error', 'This floor plan still has designs. Move them first.');
        $this->actingAs($admin)->delete(route('admin.labels.destroy', $label))->assertSessionHas('error');
    }

    public function test_visitors_filter_by_floor_plan_size_and_panorama(): void
    {
        $plan = FloorPlan::where('slug', '2-bedroom')->first();
        $small = $this->design('Small flat', ['floor_plan_id' => $plan->id, 'area_sqm' => 92]);
        $large = $this->design('Large house', ['area_sqm' => 128]);
        $tour = $this->design('Tour house', ['area_sqm' => 110]);
        DesignImage::create(['design_id' => $tour->id, 'url' => '/storage/designs/pano.jpg', 'kind' => 'panorama', 'floor' => 1, 'sort_order' => 0]);
        $small->update(['label_id' => Label::where('slug', 'new')->value('id')]);

        $this->get(route('designs.index'))->assertOk()->assertSee('Floor plan')->assertSee('90 m²')->assertSee('120 m²')->assertSee('/images/labels/new.svg', false)->assertSee('360° panorama only');
        $page = $this->get(route('designs.index', ['floorPlan' => '2-bedroom']))->assertOk()->assertSee('2 bedroom');
        $this->assertSame(['Small flat'], $page->viewData('designs')->pluck('title')->all());
        $page = $this->get(route('designs.index', ['size' => 120]))->assertOk()->assertSee('Designs around 120 m²');
        $this->assertSame(['Large house'], $page->viewData('designs')->pluck('title')->all());
        $page = $this->get(route('designs.index', ['panorama' => 1]))->assertOk()->assertSee('360° panorama designs');
        $this->assertSame(['Tour house'], $page->viewData('designs')->pluck('title')->all());
        $this->get(route('home'))->assertOk()->assertSee(route('designs.index', ['panorama' => 1]), false);
        $this->get(route('home', ['theme' => 'neon']))->assertOk()->assertSee(route('designs.index', ['panorama' => 1]), false);
        $this->get(route('designs.show', $small))->assertOk()->assertSee('2 bedroom')->assertSee('92 m²')->assertSee('/images/labels/new.svg', false);
        $this->get(route('designs.show', ['design' => $small, 'theme' => 'neon']))->assertOk()->assertSee('/images/labels/new.svg', false);

        // The header offers floor plans and sizes as menus, like styles and rooms, in both themes.
        foreach (['default', 'neon'] as $theme) {
            $this->get(route('home', ['theme' => $theme]))->assertOk()
                ->assertSee("menu === 'plans'", false)->assertSee("menu === 'sizes'", false)
                ->assertSee(route('designs.index', ['floorPlan' => '2-bedroom']), false)
                ->assertSee(route('designs.index', ['size' => 120]), false);
        }
    }

    public function test_hero_shows_one_image_static_and_several_as_a_slideshow(): void
    {
        $admin = $this->admin();
        $this->get(route('home'))->assertOk()->assertSee('heroSlides(1)', false)->assertDontSee('aria-label="Hero slides"', false);

        $this->actingAs($admin)->put(route('admin.settings.update'), ['siteName' => 'Home Studio', 'heroImages' => ['/images/a.jpg', '', '/images/b.jpg', '/images/c.jpg']])->assertRedirect();
        $this->assertSame(['/images/a.jpg', '/images/b.jpg', '/images/c.jpg'], Setting::get('heroImages'));
        $this->get(route('home'))->assertOk()->assertSee('heroSlides(3)', false)->assertSee('aria-label="Hero slides"', false)->assertSee('/images/b.jpg', false);
        $this->get(route('home', ['theme' => 'neon']))->assertOk()->assertSee('heroSlides(3)', false);
        $this->actingAs($admin)->get(route('admin.settings.edit'))->assertOk()->assertSee('Hero slideshow images');
    }
}
