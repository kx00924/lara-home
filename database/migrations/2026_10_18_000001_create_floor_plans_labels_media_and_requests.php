<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Floor plans and image labels for designs, books & videos (media items) with
 * their own categories, custom design orders (requests) with admin-managed
 * option groups, and orders that can point at a design or a media item.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('floor_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('labels', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable(); // the badge artwork shown on cards
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::table('designs', function (Blueprint $table) {
            $table->foreignId('floor_plan_id')->nullable()->after('room_type_id')->constrained()->nullOnDelete();
            $table->foreignId('label_id')->nullable()->after('floor_plan_id')->constrained()->nullOnDelete();
        });

        Schema::create('media_categories', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10); // book|video
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['type', 'slug']);
        });

        Schema::create('media_items', function (Blueprint $table) {
            $table->id();
            $table->string('type', 10)->index(); // book|video
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('summary', 500)->nullable();
            $table->text('description')->nullable();
            $table->foreignId('media_category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('cover_image')->nullable();
            $table->string('file_path')->nullable(); // on the private "local" disk
            $table->string('file_name')->nullable();
            $table->string('file_mime', 100)->nullable();
            $table->unsignedBigInteger('file_size')->default(0);
            $table->string('author')->nullable();
            $table->unsignedInteger('pages')->nullable(); // books
            $table->unsignedInteger('duration_seconds')->nullable(); // videos
            $table->decimal('price', 10, 2)->default(0);
            $table->string('currency', 3)->default('USD');
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('featured')->default(false);
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('purchases')->default(0);
            $table->timestamps();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('media_item_id')->nullable()->after('design_id')->constrained()->nullOnDelete();
        });
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('design_id')->nullable()->change();
        });

        Schema::create('request_option_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('hint')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('request_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('request_option_group_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('design_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number'); // 1, 2, 3 … per customer
            $table->string('contact_id');
            $table->foreignId('floor_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('area_sqm')->nullable();
            $table->text('notes')->nullable();
            $table->json('options')->nullable(); // {group id: option id}
            $table->string('status', 20)->default('new')->index(); // new|in_review|completed|cancelled
            $table->text('result_note')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'number']);
        });

        Schema::create('design_request_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('design_request_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->index(); // photo|furniture|requirement|result
            $table->string('path'); // on the private "local" disk
            $table->string('name');
            $table->string('mime', 100)->nullable();
            $table->unsignedBigInteger('size')->default(0);
            $table->string('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $this->seedDefaults();
    }

    /** Sensible starting data so the new admin pages are not empty on an existing site. */
    private function seedDefaults(): void
    {
        $now = now();
        $rows = fn (array $names, array $extra = []) => collect($names)->map(fn ($name, $i) => $extra + ['name' => $name, 'slug' => Str::slug($name), 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now])->all();

        DB::table('floor_plans')->insert($rows(['Studio', '1 bedroom', '2 bedroom', '3 bedroom', '4+ bedroom', 'Duplex / two floors']));
        DB::table('labels')->insert([
            ['name' => 'New', 'slug' => 'new', 'image' => '/images/labels/new.svg', 'sort_order' => 1, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Discount', 'slug' => 'discount', 'image' => '/images/labels/discount.svg', 'sort_order' => 2, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Trending', 'slug' => 'trending', 'image' => '/images/labels/trending.svg', 'sort_order' => 3, 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Suggested', 'slug' => 'suggested', 'image' => '/images/labels/suggested.svg', 'sort_order' => 4, 'created_at' => $now, 'updated_at' => $now],
        ]);
        DB::table('media_categories')->insert(array_merge(
            $rows(['Interior basics', 'Styling & colour', 'Renovation guides', 'Small spaces'], ['type' => 'book']),
            $rows(['Home tours', 'Tutorials', 'Before & after', 'Designer talks'], ['type' => 'video']),
        ));

        $groups = [
            'Budget' => ['Under $5,000', '$5,000 – $15,000', '$15,000 – $40,000', 'Over $40,000'],
            'Preferred style' => ['Japandi', 'Zen Minimalist', 'Modern Hanok', 'Scandinavian', 'Modern Luxury', 'Not sure, surprise me'],
            'Timeline' => ['As soon as possible', 'Within 1 month', 'Within 3 months', 'Just planning'],
            'Rooms to design' => ['Whole home', 'Living room', 'Bedroom', 'Kitchen', 'Bathroom', 'Home office'],
            'Existing furniture' => ['Keep everything', 'Keep some pieces', 'Replace everything'],
            'Colour mood' => ['Warm neutrals', 'Cool neutrals', 'Dark & moody', 'Bright & airy', 'Bold accents'],
        ];
        $g = 0;
        foreach ($groups as $name => $options) {
            $groupId = DB::table('request_option_groups')->insertGetId(['name' => $name, 'sort_order' => ++$g, 'created_at' => $now, 'updated_at' => $now]);
            DB::table('request_options')->insert(collect($options)->map(fn ($o, $i) => ['request_option_group_id' => $groupId, 'name' => $o, 'sort_order' => $i + 1, 'created_at' => $now, 'updated_at' => $now])->all());
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('design_request_files');
        Schema::dropIfExists('design_requests');
        Schema::dropIfExists('request_options');
        Schema::dropIfExists('request_option_groups');
        Schema::table('orders', fn (Blueprint $table) => $table->dropConstrainedForeignId('media_item_id'));
        Schema::dropIfExists('media_items');
        Schema::dropIfExists('media_categories');
        Schema::table('designs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('floor_plan_id');
            $table->dropConstrainedForeignId('label_id');
        });
        Schema::dropIfExists('labels');
        Schema::dropIfExists('floor_plans');
    }
};
