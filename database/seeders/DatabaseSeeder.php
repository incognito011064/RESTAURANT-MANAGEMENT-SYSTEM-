<?php

namespace Database\Seeders;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Chef;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Gallery;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\Permission;
use App\Models\Position;
use App\Models\ReservationSeat;
use App\Models\Review;
use App\Models\RestaurantSetting;
use App\Models\Role;
use App\Models\SocialLink;
use App\Models\User;
use App\Models\WebsiteSection;
use App\Models\WebsiteSetting;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo data and demo accounts may only be seeded locally or in tests.');
        }
        $permissionDefinitions = [
            ['name' => 'View Dashboard', 'slug' => 'dashboard.view', 'module' => 'dashboard'],
            ['name' => 'Manage Users', 'slug' => 'users.manage', 'module' => 'users'],
            ['name' => 'Manage Employees', 'slug' => 'employees.manage', 'module' => 'employees'],
            ['name' => 'Manage Attendance', 'slug' => 'attendance.manage', 'module' => 'attendance'],
            ['name' => 'Manage Payroll', 'slug' => 'payroll.manage', 'module' => 'payroll'],
            ['name' => 'Manage Menu', 'slug' => 'menu.manage', 'module' => 'menu'],
            ['name' => 'Manage Offers', 'slug' => 'offers.manage', 'module' => 'offers'],
            ['name' => 'Manage Reviews', 'slug' => 'reviews.manage', 'module' => 'reviews'],
            ['name' => 'Manage Reservations', 'slug' => 'reservations.manage', 'module' => 'reservations'],
            ['name' => 'Manage Website', 'slug' => 'website.manage', 'module' => 'website'],
            ['name' => 'Manage Media', 'slug' => 'media.manage', 'module' => 'media'],
            ['name' => 'View Reports', 'slug' => 'reports.view', 'module' => 'reports'],
            ['name' => 'Manage Roles', 'slug' => 'roles.manage', 'module' => 'roles'],
            ['name' => 'Manage Permissions', 'slug' => 'permissions.manage', 'module' => 'permissions'],
            ['name' => 'Manage Settings', 'slug' => 'settings.manage', 'module' => 'settings'],
            ['name' => 'Manage Chefs', 'slug' => 'chefs.manage', 'module' => 'chefs'],
            ['name' => 'Manage Gallery', 'slug' => 'gallery.manage', 'module' => 'gallery'],
        ];

        $permissions = collect($permissionDefinitions)->mapWithKeys(function (array $permission) {
            return [$permission['slug'] => Permission::updateOrCreate(['slug' => $permission['slug']], $permission)];
        });

        $roles = [];
        foreach ([
            ['name' => 'Super Admin', 'slug' => 'super-admin', 'description' => 'Unrestricted system administrator.'],
            ['name' => 'Admin', 'slug' => 'admin', 'description' => 'Restaurant administrator.'],
            ['name' => 'Manager', 'slug' => 'manager', 'description' => 'Operations and guest experience manager.'],
            ['name' => 'HR / Payroll', 'slug' => 'hr-payroll', 'description' => 'People operations and payroll specialist.'],
            ['name' => 'Employee', 'slug' => 'employee', 'description' => 'Employee self-service access.'],
            ['name' => 'Customer', 'slug' => 'customer', 'description' => 'Public customer account.'],
        ] as $definition) {
            $roles[$definition['slug']] = Role::updateOrCreate(['slug' => $definition['slug']], $definition);
        }

        $allPermissions = $permissions->pluck('id')->all();
        $roles['super-admin']->permissions()->sync($allPermissions);
        $roles['admin']->permissions()->sync($allPermissions);
        $roles['manager']->permissions()->sync($permissions->only([
            'dashboard.view', 'employees.manage', 'menu.manage', 'offers.manage', 'reviews.manage',
            'reservations.manage', 'website.manage', 'chefs.manage', 'gallery.manage', 'reports.view',
        ])->pluck('id')->all());
        $roles['hr-payroll']->permissions()->sync($permissions->only([
            'dashboard.view', 'employees.manage', 'attendance.manage', 'payroll.manage', 'reports.view',
        ])->pluck('id')->all());
        $roles['employee']->permissions()->sync($permissions->only(['attendance.manage'])->pluck('id')->all());
        $roles['customer']->permissions()->sync([]);

        $seedPassword = env('SEED_USER_PASSWORD');
        if (blank($seedPassword)) {
            $seedPassword = bin2hex(random_bytes(16));
            $this->command?->warn('SEED_USER_PASSWORD was not set. A temporary seed password was generated: '.$seedPassword);
            $this->command?->warn('Store this password securely. It will not be shown again.');
        }

        User::firstOrCreate(
            ['email' => 'admin@restfood.test'],
            ['name' => 'Restfood Administrator', 'password' => $seedPassword, 'role_id' => $roles['super-admin']->id, 'status' => 'active', 'must_change_password' => true]
        );
        User::firstOrCreate(
            ['email' => 'manager@restfood.test'],
            ['name' => 'Avery Morgan', 'password' => $seedPassword, 'role_id' => $roles['manager']->id, 'status' => 'active']
        );
        User::firstOrCreate(
            ['email' => 'hr@restfood.test'],
            ['name' => 'Jordan Lee', 'password' => $seedPassword, 'role_id' => $roles['hr-payroll']->id, 'status' => 'active']
        );
        User::firstOrCreate(
            ['email' => 'guest@restfood.test'],
            ['name' => 'Restfood Guest', 'password' => $seedPassword, 'role_id' => $roles['customer']->id, 'status' => 'active']
        );

        $departments = [];
        foreach (['Kitchen', 'Front of House', 'Beverage', 'Administration'] as $name) {
            $departments[$name] = Department::updateOrCreate(['name' => $name], ['is_active' => true]);
        }
        $positions = [];
        foreach ([
            ['name' => 'Executive Chef', 'department_id' => $departments['Kitchen']->id],
            ['name' => 'Sous Chef', 'department_id' => $departments['Kitchen']->id],
            ['name' => 'Guest Experience Lead', 'department_id' => $departments['Front of House']->id],
            ['name' => 'Master Sommelier', 'department_id' => $departments['Beverage']->id],
        ] as $definition) {
            $positions[$definition['name']] = Position::updateOrCreate(['name' => $definition['name']], $definition);
        }

        $employeeUser = User::firstOrCreate(
            ['email' => 'employee@restfood.test'],
            ['name' => 'Maya Santos', 'password' => $seedPassword, 'role_id' => $roles['employee']->id, 'status' => 'active']
        );
        $employee = Employee::updateOrCreate(
            ['employee_id' => 'RF-001'],
            [
                'user_id' => $employeeUser->id, 'first_name' => 'Maya', 'last_name' => 'Santos',
                'email' => $employeeUser->email, 'phone' => '+1 555 014 2201',
                'department_id' => $departments['Kitchen']->id, 'position_id' => $positions['Sous Chef']->id,
                'role_title' => 'Sous Chef', 'daily_rate' => 185, 'hire_date' => '2022-04-18',
                'status' => 'active', 'qr_token' => Str::uuid(), 'emergency_name' => 'Elena Santos',
                'emergency_phone' => '+1 555 014 2202',
            ]
        );
        Attendance::updateOrCreate(
            ['employee_id' => $employee->id, 'attendance_date' => Carbon::today()],
            ['time_in' => Carbon::today()->setTime(7, 56), 'status' => 'present', 'late_minutes' => 0]
        );

        AttendanceSetting::updateOrCreate(['id' => 1], [
            'work_start' => '08:00:00', 'grace_period' => 15, 'work_end' => '17:00:00',
            'break_duration' => 60, 'overtime_start' => '17:30:00',
        ]);

        foreach ([
            ['name' => 'Main Dining Room', 'capacity' => 60, 'description' => 'The room at the heart of the Restfood experience.'],
            ['name' => 'Romantic Terrace', 'capacity' => 24, 'description' => 'Open-air dining beneath the city lights.'],
            ['name' => "Chef's Counter", 'capacity' => 10, 'description' => 'An intimate front-row seat to the kitchen.'],
            ['name' => 'Private Lounge', 'capacity' => 16, 'description' => 'A discreet setting for celebrations and gatherings.'],
        ] as $seat) {
            ReservationSeat::updateOrCreate(['name' => $seat['name']], $seat);
        }

        $categoryData = [
            ['name' => 'Starters', 'slug' => 'starters', 'description' => 'Small plates with a point of view.', 'sort_order' => 1],
            ['name' => 'Main Courses', 'slug' => 'main-courses', 'description' => 'The signatures that define our table.', 'sort_order' => 2],
            ['name' => 'Wood-Fired Pizza', 'slug' => 'wood-fired-pizza', 'description' => 'Ancient heat, considered ingredients.', 'sort_order' => 3],
            ['name' => 'Gourmet Burgers', 'slug' => 'gourmet-burgers', 'description' => 'Handcrafted, unapologetically indulgent.', 'sort_order' => 4],
            ['name' => 'Artisan Desserts', 'slug' => 'artisan-desserts', 'description' => 'A final note worth lingering over.', 'sort_order' => 5],
            ['name' => 'Drinks', 'slug' => 'drinks', 'description' => 'Bright, balanced, and refreshing.', 'sort_order' => 6],
            ['name' => 'Craft Cocktails', 'slug' => 'craft-cocktails', 'description' => 'Liquid compositions from our bar team.', 'sort_order' => 7],
            ['name' => 'Wine', 'slug' => 'wine', 'description' => 'Old world soul, new world curiosity.', 'sort_order' => 8],
        ];
        $categories = collect($categoryData)->mapWithKeys(function (array $category) {
            return [$category['slug'] => MenuCategory::updateOrCreate(['slug' => $category['slug']], $category + ['is_active' => true])];
        });

        foreach ([
            ['category' => 'starters', 'name' => 'Ember-Roasted Bone Marrow', 'slug' => 'ember-roasted-bone-marrow', 'description' => 'Sourdough, smoked sea salt, pickled shallot, and parsley ash.', 'price' => 18, 'ingredients' => 'Bone marrow, sourdough, shallot, parsley', 'dietary_tags' => ['house favorite'], 'featured' => false],
            ['category' => 'starters', 'name' => 'Yellowfin Tuna Crudo', 'slug' => 'yellowfin-tuna-crudo', 'description' => 'Citrus kosho, compressed cucumber, sesame, and shiso.', 'price' => 21, 'ingredients' => 'Yellowfin tuna, citrus, cucumber, sesame, shiso', 'dietary_tags' => ['gluten-free'], 'featured' => false],
            ['category' => 'main-courses', 'name' => 'Truffle Lobster Risotto', 'slug' => 'truffle-lobster-risotto', 'description' => 'Carolina rice, Maine lobster, black truffle, and aged parmesan.', 'price' => 42, 'ingredients' => 'Lobster, carnaroli rice, black truffle, parmesan', 'dietary_tags' => ['chef recommendation'], 'featured' => true, 'chef_recommendation' => 'Pair with a mineral-driven white Burgundy.'],
            ['category' => 'main-courses', 'name' => '28-Day Dry-Aged Tomahawk', 'slug' => '28-day-dry-aged-tomahawk', 'description' => 'Wood-fired prime beef, embered onion, bordelaise, and bone marrow butter.', 'price' => 78, 'ingredients' => 'Prime beef, onion, red wine, bone marrow', 'dietary_tags' => ['for sharing', 'limited'], 'featured' => true, 'chef_recommendation' => 'Our signature cut, carved tableside.'],
            ['category' => 'main-courses', 'name' => 'Black Garlic Pasta', 'slug' => 'black-garlic-pasta', 'description' => 'Hand-cut mafaldine, roasted mushroom, black garlic, and pecorino.', 'price' => 29, 'ingredients' => 'Mafaldine, mushroom, black garlic, pecorino', 'dietary_tags' => ['vegetarian'], 'featured' => false],
            ['category' => 'wood-fired-pizza', 'name' => 'Wood-Fired Margherita', 'slug' => 'wood-fired-margherita', 'description' => 'San Marzano tomato, fior di latte, basil, and olive oil.', 'price' => 19, 'ingredients' => 'San Marzano tomato, mozzarella, basil', 'dietary_tags' => ['vegetarian'], 'featured' => false],
            ['category' => 'gourmet-burgers', 'name' => 'The Restfood Burger', 'slug' => 'the-restfood-burger', 'description' => 'Dry-aged beef, smoked cheddar, onion jam, and brioche.', 'price' => 24, 'ingredients' => 'Dry-aged beef, cheddar, onion, brioche', 'dietary_tags' => ['house favorite'], 'featured' => false],
            ['category' => 'artisan-desserts', 'name' => 'Dark Chocolate Fondant', 'slug' => 'dark-chocolate-fondant', 'description' => '72% chocolate, salted caramel, malted milk ice cream.', 'price' => 15, 'ingredients' => 'Dark chocolate, caramel, milk, malt', 'dietary_tags' => ['vegetarian'], 'featured' => true],
            ['category' => 'craft-cocktails', 'name' => 'The Golden Hour', 'slug' => 'the-golden-hour', 'description' => 'Bourbon, saffron honey, lemon, and aromatic bitters.', 'price' => 16, 'ingredients' => 'Bourbon, saffron honey, lemon, bitters', 'dietary_tags' => ['signature cocktail'], 'featured' => false],
            ['category' => 'wine', 'name' => 'Willamette Valley Pinot Noir', 'slug' => 'willamette-valley-pinot-noir', 'description' => 'Silken red fruit, forest floor, and a long, precise finish.', 'price' => 18, 'ingredients' => 'Pinot Noir, Oregon', 'dietary_tags' => ['by the glass'], 'featured' => false],
        ] as $item) {
            $category = $categories->get($item['category']);
            if (! $category instanceof MenuCategory) {
                throw new \RuntimeException('The menu category '.$item['category'].' was not seeded.');
            }
            MenuItem::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'menu_category_id' => $category->id, 'name' => $item['name'], 'description' => $item['description'],
                    'price' => $item['price'], 'ingredients' => $item['ingredients'], 'dietary_tags' => $item['dietary_tags'],
                    'featured' => $item['featured'], 'available' => true, 'status' => 'active',
                    'preparation_time' => 25, 'chef_recommendation' => $item['chef_recommendation'] ?? null,
                ]
            );
        }

        foreach ([
            ['title' => 'Golden Hour Aperitivo', 'slug' => 'golden-hour-aperitivo', 'description' => 'Join us between 4 and 6pm for a curated cocktail and small plate pairing.', 'discount' => 20, 'discount_type' => 'percent', 'starts_at' => Carbon::today()->subMonth(), 'ends_at' => Carbon::today()->addMonths(2), 'featured' => true],
            ['title' => 'Sunday At The Table', 'slug' => 'sunday-at-the-table', 'description' => 'A four-course family-style menu designed for long lunches and good company.', 'discount' => null, 'discount_type' => 'complimentary', 'starts_at' => Carbon::today(), 'ends_at' => Carbon::today()->addMonths(4), 'featured' => true],
        ] as $offer) {
            Offer::updateOrCreate(['slug' => $offer['slug']], $offer + ['is_active' => true]);
        }

        foreach ([
            ['name' => 'Camille Laurent', 'position' => 'Executive Chef', 'biography' => 'A restless student of fire, fermentation, and the quiet power of excellent produce.', 'signature_dish' => 'Truffle Lobster Risotto', 'photo' => 'https://images.unsplash.com/photo-1577219491135-ce391730fb2c?auto=format&fit=crop&w=900&q=85', 'display_order' => 1],
            ['name' => 'Mateo Alvarez', 'position' => 'Head Pastry Chef', 'biography' => 'Mateo turns familiar comforts into precise, playful final courses.', 'signature_dish' => 'Dark Chocolate Fondant', 'photo' => 'https://images.unsplash.com/photo-1556910103-1c02745aae4d?auto=format&fit=crop&w=900&q=85', 'display_order' => 2],
            ['name' => 'Iris Nakamura', 'position' => 'Master Sommelier', 'biography' => 'A thoughtful guide to bottles with a sense of place and a reason to be here.', 'signature_dish' => 'Willamette Valley Pinot Noir', 'photo' => 'https://images.unsplash.com/photo-1583394293214-28ded15ee548?auto=format&fit=crop&w=900&q=85', 'display_order' => 3],
        ] as $chef) {
            Chef::updateOrCreate(['name' => $chef['name']], $chef + ['status' => 'active']);
        }

        foreach ([
            ['title' => 'The pass at golden hour', 'caption' => 'Every plate leaves the kitchen with intention.', 'category' => 'Dishes', 'image' => 'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=1200&q=85', 'display_order' => 1],
            ['title' => 'A table set for the evening', 'caption' => 'Warm light, linen, and room to linger.', 'category' => 'Interior', 'image' => 'https://images.unsplash.com/photo-1515003197210-e0cd71810b5f?auto=format&fit=crop&w=1200&q=85', 'display_order' => 2],
            ['title' => 'The bar, after dark', 'caption' => 'Small-batch spirits and a little bit of theatre.', 'category' => 'Cocktails', 'image' => 'https://images.unsplash.com/photo-1514933651103-005eec06c04b?auto=format&fit=crop&w=1200&q=85', 'display_order' => 3],
            ['title' => 'The room in motion', 'caption' => 'The best nights are shared.', 'category' => 'Events', 'image' => 'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=1200&q=85', 'display_order' => 4],
            ['title' => 'A study in texture', 'caption' => 'Ingredients chosen for flavor and feeling.', 'category' => 'Dishes', 'image' => 'https://images.unsplash.com/photo-1547592180-85f173990554?auto=format&fit=crop&w=1200&q=85', 'display_order' => 5],
        ] as $image) {
            Gallery::updateOrCreate(['title' => $image['title']], $image + ['alt_text' => $image['title'], 'is_active' => true]);
        }

        foreach ([
            ['name' => 'Elena Ward', 'rating' => 5, 'review' => 'An extraordinary evening from the first pour to the last bite. Restfood makes dinner feel like an occasion.', 'verified_customer' => true, 'featured' => true],
            ['name' => 'Marcus Bell', 'rating' => 5, 'review' => 'The tomahawk was spectacular, but it was the calm, thoughtful service that made us plan our next visit before dessert.', 'verified_customer' => true, 'featured' => true],
            ['name' => 'Sofia Reyes', 'rating' => 4, 'review' => 'Beautiful room, generous flavors, and a wine pairing that genuinely changed the meal.', 'verified_customer' => true, 'featured' => false],
        ] as $review) {
            Review::updateOrCreate(['name' => $review['name']], $review + ['status' => 'approved']);
        }

        foreach ([
            ['key' => 'site_name', 'value' => 'Restfood', 'group' => 'general'],
            ['key' => 'tagline', 'value' => 'Where Culinary Artistry Meets Timeless Elegance', 'group' => 'general'],
            ['key' => 'meta_description', 'value' => 'Restfood is a cinematic dining room for fire-led cooking, thoughtful hospitality, and evenings worth remembering.', 'group' => 'seo'],
            ['key' => 'logo_text', 'value' => 'RESTFOOD', 'group' => 'theme'],
            ['key' => 'primary_color', 'value' => '#E5A638', 'group' => 'theme'],
            ['key' => 'secondary_color', 'value' => '#C68223', 'group' => 'theme'],
            ['key' => 'background_color', 'value' => '#0B0B0C', 'group' => 'theme'],
            ['key' => 'text_color', 'value' => '#FFFFFF', 'group' => 'theme'],
            ['key' => 'hero_image', 'value' => 'https://images.unsplash.com/photo-1515003197210-e0cd71810b5f?auto=format&fit=crop&w=2200&q=90', 'group' => 'theme'],
        ] as $setting) {
            WebsiteSetting::updateOrCreate(['key' => $setting['key']], $setting + ['type' => 'text']);
        }

        WebsiteSection::updateOrCreate(['section_key' => 'hero'], [
            'eyebrow' => 'EST. 2012  •  LUXURY CULINARY EXPERIENCE',
            'title' => 'Where Culinary Artistry Meets Timeless Elegance',
            'content' => 'Indulge in a sensory journey crafted by world-class chefs using organic, locally sourced ingredients and ancient wood-fired techniques.',
            'image' => 'https://images.unsplash.com/photo-1515003197210-e0cd71810b5f?auto=format&fit=crop&w=2200&q=90',
            'data' => ['primary_cta' => 'Explore Full Menu', 'primary_link' => '#menu', 'secondary_cta' => 'Reserve Your Table', 'secondary_link' => '#reserve'],
            'sort_order' => 1, 'is_active' => true,
        ]);
        WebsiteSection::updateOrCreate(['section_key' => 'stats'], [
            'eyebrow' => 'THE RESTFOOD STANDARD', 'title' => 'A table built on intention.',
            'data' => ['items' => [
                ['value' => '15+', 'label' => 'Years of excellence'], ['value' => '3', 'label' => 'Culinary directors'],
                ['value' => '100%', 'label' => 'Organic & local produce'], ['value' => '4.9/5', 'label' => 'Guest satisfaction'],
            ]], 'sort_order' => 2, 'is_active' => true,
        ]);
        WebsiteSection::updateOrCreate(['section_key' => 'story'], [
            'eyebrow' => 'OUR CULINARY PHILOSOPHY', 'title' => 'Good food remembers where it came from.',
            'content' => 'Restfood began with a simple belief: the most memorable meals are rooted in the places, people, and seasons that make them possible. We cook over live fire, work closely with local growers, and leave room for the unexpected.',
            'image' => 'https://images.unsplash.com/photo-1600891964092-4316c288032e?auto=format&fit=crop&w=1200&q=85',
            'data' => ['secondary_image' => 'https://images.unsplash.com/photo-1559339352-11d035aa65de?auto=format&fit=crop&w=900&q=85', 'badge' => 'FIRE  •  FIELD  •  TABLE', 'features' => [
                ['title' => 'Farm-to-table freshness', 'text' => 'Produce at its peak, sourced with respect.'],
                ['title' => 'Masterful craftsmanship', 'text' => 'Time, heat, and technique in balance.'],
                ['title' => 'Intimate ambience', 'text' => 'A room designed for staying awhile.'],
            ]], 'sort_order' => 3, 'is_active' => true,
        ]);
        WebsiteSection::updateOrCreate(['section_key' => 'specials'], [
            'eyebrow' => 'FROM THE FIRE', 'title' => 'Tonight, worth making plans for.',
            'content' => 'Limited plates, seasonal ingredients, and the signatures our kitchen is proudest to serve.',
            'sort_order' => 4, 'is_active' => true,
        ]);
        WebsiteSection::updateOrCreate(['section_key' => 'contact'], [
            'eyebrow' => 'COME FIND US', 'title' => 'Make an evening of it.',
            'content' => 'For celebrations, quiet dinners, and everything worth gathering around.',
            'sort_order' => 5, 'is_active' => true,
        ]);

        foreach ([
            ['key' => 'address', 'value' => '48 Mercer Street, Old Town, New York'],
            ['key' => 'phone', 'value' => '+1 (212) 555-0148'],
            ['key' => 'email', 'value' => 'hello@restfood.test'],
            ['key' => 'opening_hours', 'value' => "Tuesday - Thursday 5:00 PM - 10:00 PM\nFriday - Saturday 5:00 PM - 11:00 PM\nSunday 11:00 AM - 4:00 PM"],
            ['key' => 'latitude', 'value' => '40.7218'],
            ['key' => 'longitude', 'value' => '-74.0025'],
            ['key' => 'currency_symbol', 'value' => '₱'],
        ] as $setting) {
            RestaurantSetting::updateOrCreate(['key' => $setting['key']], $setting + ['type' => 'text']);
        }

        foreach ([
            ['platform' => 'instagram', 'label' => '@restfood', 'url' => 'https://instagram.com', 'display_order' => 1],
            ['platform' => 'facebook', 'label' => 'Restfood', 'url' => 'https://facebook.com', 'display_order' => 2],
        ] as $social) {
            SocialLink::updateOrCreate(['platform' => $social['platform']], $social + ['is_active' => true]);
        }
    }
}
