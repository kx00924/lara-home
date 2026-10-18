<?php

namespace Tests\Feature;

use App\Models\MediaCategory;
use App\Models\MediaItem;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::create(['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'secret123', 'role' => 'admin']);
    }

    private function customer(): User
    {
        return User::create(['name' => 'Customer', 'email' => 'c@example.com', 'password' => 'secret123']);
    }

    private function book(float $price, bool $withFile = true): MediaItem
    {
        if ($withFile) {
            Storage::disk('local')->put('media/guide.pdf', '%PDF-1.4 test');
        }

        return MediaItem::create([
            'type' => 'book', 'title' => 'Calm Interiors', 'summary' => 'A short guide.', 'author' => 'Studio Sora', 'pages' => 48, 'price' => $price,
            'media_category_id' => MediaCategory::where('type', 'book')->value('id'), 'is_active' => true,
            'file_path' => $withFile ? 'media/guide.pdf' : null, 'file_name' => $withFile ? 'guide.pdf' : null, 'file_mime' => $withFile ? 'application/pdf' : null, 'file_size' => $withFile ? 13 : 0,
        ]);
    }

    public function test_admin_creates_a_book_with_an_uploaded_file_and_a_category(): void
    {
        Storage::fake('local');
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.media-categories.store'), ['type' => 'video', 'name' => 'Masterclass', 'is_active' => 1])->assertSessionHas('success', 'Category created.');
        $this->assertNotNull(MediaCategory::where('type', 'video')->where('slug', 'masterclass')->first());

        $upload = $this->actingAs($admin)->post(route('admin.media.upload-file'), ['file' => UploadedFile::fake()->create('guide.pdf', 300, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
        $path = $upload->json('path');
        $this->assertStringStartsWith('media/', $path);
        Storage::disk('local')->assertExists($path);
        $this->actingAs($admin)->post(route('admin.media.upload-file'), ['file' => UploadedFile::fake()->create('notes.txt', 10, 'text/plain')], ['Accept' => 'application/json'])->assertStatus(422);

        $this->actingAs($admin)->post(route('admin.media.store'), [
            'type' => 'book', 'title' => 'Calm Interiors', 'summary' => 'A short guide.', 'author' => 'Studio Sora', 'pages' => 48, 'price' => 12,
            'media_category_id' => MediaCategory::where('type', 'book')->value('id'), 'is_active' => 1,
            'file_path' => $path, 'file_name' => 'guide.pdf', 'file_mime' => 'application/pdf', 'file_size' => 307200,
        ])->assertRedirect()->assertSessionHas('success', 'Item created.');
        $item = MediaItem::where('slug', 'calm-interiors')->firstOrFail();
        $this->assertSame([$path, 'guide.pdf', 48, 12.0], [$item->file_path, $item->file_name, $item->pages, $item->price]);

        $this->actingAs($admin)->get(route('admin.media.index'))->assertOk()->assertSee('Calm Interiors')->assertSee('300 KB');
        $this->actingAs($admin)->get(route('admin.media.edit', $item))->assertOk()->assertSee('guide.pdf');
        $this->actingAs($admin)->post(route('admin.media.bulk'), ['action' => 'deactivate', 'ids' => [$item->id]])->assertSessionHas('success', '1 item(s) deactivated.');
        $this->assertFalse($item->fresh()->is_active);
        $this->actingAs($admin)->get(route('media.show', ['books', $item]))->assertOk(); // admins can still preview
        auth()->logout();
        $this->get(route('media.show', ['books', $item]))->assertNotFound(); // visitors cannot

        $this->actingAs($admin)->delete(route('admin.media.destroy', $item))->assertRedirect();
        Storage::disk('local')->assertMissing($path);
        $this->assertNull(MediaItem::find($item->id));
    }

    public function test_books_and_videos_pages_list_items_with_filters_and_navigation_links(): void
    {
        Storage::fake('local');
        $book = $this->book(0);
        MediaItem::create(['type' => 'video', 'title' => 'Seoul Loft Tour', 'price' => 9, 'duration_seconds' => 1530, 'is_active' => true, 'media_category_id' => MediaCategory::where('type', 'video')->value('id')]);
        MediaItem::create(['type' => 'video', 'title' => 'Hidden draft', 'price' => 0, 'is_active' => false]);

        $this->get(route('media.index', 'books'))->assertOk()->assertSee('Books')->assertSee('Calm Interiors')->assertDontSee('Seoul Loft Tour')->assertSee('48 pages');
        $this->get(route('media.index', 'videos'))->assertOk()->assertSee('Seoul Loft Tour')->assertSee('25 min')->assertDontSee('Hidden draft');
        $this->get(route('media.index', ['type' => 'books', 'category' => $book->category->slug]))->assertOk()->assertSee('Calm Interiors');
        $this->get(route('media.index', ['type' => 'books', 'price' => 'paid']))->assertOk()->assertSee('Nothing here yet.');
        $this->get('/magazines')->assertNotFound();
        foreach (['default', 'neon'] as $theme) {
            $this->get(route('home', ['theme' => $theme]))->assertOk()->assertSee(route('media.index', 'books'), false)->assertSee(route('media.index', 'videos'), false);
        }
    }

    public function test_free_items_open_for_everyone_and_paid_items_unlock_after_checkout(): void
    {
        Storage::fake('local');
        $free = $this->book(0);
        $this->get(route('media.show', ['books', $free]))->assertOk()->assertSee('Read online')->assertSee(route('media.file', ['books', $free]), false);
        $this->get(route('media.file', ['books', $free]))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get(route('media.file', ['books', $free, 'download' => 1]))->assertOk()->assertHeader('Content-Disposition', 'attachment; filename=guide.pdf');

        $paid = MediaItem::create(['type' => 'book', 'title' => 'Premium Lookbook', 'price' => 15, 'is_active' => true, 'file_path' => 'media/guide.pdf', 'file_name' => 'look.pdf', 'file_mime' => 'application/pdf', 'file_size' => 13]);
        $this->get(route('media.show', ['books', $paid]))->assertOk()->assertSee('Sign in to unlock')->assertSee('Unlock to read');
        $this->get(route('media.file', ['books', $paid]))->assertForbidden();

        $customer = $this->customer();
        $this->actingAs($customer)->get(route('media.file', ['books', $paid]))->assertForbidden();
        $this->actingAs($customer)->post(route('checkout.media', ['books', $paid]))->assertRedirect();
        $order = Order::where('user_id', $customer->id)->where('media_item_id', $paid->id)->firstOrFail();
        $this->assertSame(['pending', 15.0], [$order->status, $order->amount]);
        $this->actingAs($customer)->get(route('checkout.show', $order))->assertOk()->assertSee('Premium Lookbook')->assertSee('PDF to read online or download');
        $this->actingAs($customer)->post(route('checkout.pay', $order), ['outcome' => 'success'])->assertRedirect(route('checkout.success', ['order' => $order->id]));
        $this->assertSame(1, $paid->fresh()->purchases);
        $this->actingAs($customer)->get(route('checkout.success', ['order' => $order->id]))->assertOk()->assertSee('Premium Lookbook')->assertSee('Read online');
        $this->actingAs($customer)->get(route('media.file', ['books', $paid]))->assertOk();
        $this->actingAs($customer)->get(route('media.show', ['books', $paid]))->assertOk()->assertSee('Download PDF');
        $this->actingAs($customer)->get(route('dashboard'))->assertOk()->assertSee('Books &amp; videos', false)->assertSee('Premium Lookbook');
        $this->actingAs($customer)->get(route('dashboard', ['tab' => 'orders']))->assertOk()->assertSee('Premium Lookbook')->assertSee('Book');
        $this->actingAs($customer)->post(route('checkout.media', ['books', $paid]))->assertSessionHas('info', 'You already own this item.');

        // Refunding takes the sale back off the item.
        $this->actingAs($this->admin())->patch(route('admin.orders.update', $order), ['status' => 'refunded'])->assertRedirect();
        $this->assertSame(0, $paid->fresh()->purchases);
        $this->actingAs($customer)->get(route('media.file', ['books', $paid]))->assertForbidden();
    }

    public function test_video_files_stream_with_range_requests(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('media/tour.mp4', str_repeat('x', 1000));
        $video = MediaItem::create(['type' => 'video', 'title' => 'Range Tour', 'price' => 0, 'is_active' => true, 'file_path' => 'media/tour.mp4', 'file_name' => 'tour.mp4', 'file_mime' => 'video/mp4', 'file_size' => 1000]);

        $this->get(route('media.show', ['videos', $video]))->assertOk()->assertSee('<video', false)->assertSee('Watch now');
        $response = $this->get(route('media.file', ['videos', $video]), ['Range' => 'bytes=0-99']);
        $response->assertStatus(206)->assertHeader('Content-Range', 'bytes 0-99/1000')->assertHeader('Accept-Ranges', 'bytes');
        $this->get(route('media.file', ['books', $video]))->assertNotFound(); // wrong section for the type
    }
}
