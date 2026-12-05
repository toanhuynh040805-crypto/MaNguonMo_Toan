<?php

namespace Tests\Feature;

use App\Mail\OrderUpdateMail;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class OnlineShopTest extends TestCase
{
    use RefreshDatabase;

    private function product(int $stock = 5, int $price = 100000): Product
    {
        $category = Category::create(['name' => 'Thiết bị', 'slug' => 'thiet-bi']);
        return Product::create([
            'category_id' => $category->id,
            'name' => 'Bàn phím demo',
            'slug' => 'ban-phim-demo',
            'price' => $price,
            'stock' => $stock,
            'is_active' => true,
        ]);
    }

    public function test_homepage_is_public(): void
    {
        $this->get('/')->assertOk()->assertSee('OpenShop');
    }

    public function test_registration_cannot_grant_admin_role(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Người mua', 'email' => 'customer@example.test',
            'password' => 'password123', 'password_confirmation' => 'password123',
            'role' => 'admin',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', ['email' => 'customer@example.test', 'role' => 'customer']);
    }

    public function test_customer_cannot_access_admin_pages(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }

    public function test_checkout_creates_order_and_reduces_stock(): void
    {
        $product = $this->product(stock: 5, price: 120000);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer);

        $this->post(route('cart.add', $product), ['quantity' => 2])->assertRedirect(route('cart.index'));
        $response = $this->post(route('checkout.store'), [
            'recipient_name' => 'Khách demo',
            'phone' => '0901234567',
            'address' => '123 đường số 1, TP.HCM',
            'note' => 'Giao giờ hành chính',
        ]);
        $order = Order::firstOrFail();
        $response->assertRedirect(route('orders.show', $order));
        $this->assertSame(240000, $order->total_amount);
        $this->assertSame('pending', $order->status);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'product_id' => $product->id,
            'quantity' => 2, 'subtotal' => 240000,
        ]);
        $this->assertEmpty(session('cart', []));
    }

    public function test_checkout_rejects_order_if_stock_has_dropped(): void
    {
        $product = $this->product(stock: 5);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 3]);
        $product->update(['stock' => 2]);

        $this->post(route('checkout.store'), [
            'recipient_name' => 'Khách demo', 'phone' => '0901234567', 'address' => 'Địa chỉ demo',
        ])->assertSessionHasErrors('cart');
        $this->assertDatabaseCount('orders', 0);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_customer_cannot_view_another_customers_order(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $visitor = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $owner->id, 'recipient_name' => 'Owner',
            'phone' => '0901234567', 'address' => 'Demo', 'total_amount' => 100000, 'status' => 'pending',
        ]);
        $this->actingAs($visitor)->get(route('orders.show', $order))->assertForbidden();
        $this->actingAs($visitor)->patch(route('orders.cancel', $order))->assertForbidden();
    }

    public function test_cancel_pending_order_restores_stock_only_once(): void
    {
        $product = $this->product(stock: 4);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->post(route('checkout.store'), [
            'recipient_name' => 'Demo', 'phone' => '0901234567', 'address' => 'Địa chỉ demo',
        ]);
        $order = Order::firstOrFail();
        $this->assertSame(2, $product->fresh()->stock);
        $this->patch(route('orders.cancel', $order))->assertRedirect();
        $this->assertSame(4, $product->fresh()->stock);
        $this->assertSame('cancelled', $order->fresh()->status);
        $this->patch(route('orders.cancel', $order))->assertRedirect();
        $this->assertSame(4, $product->fresh()->stock);
    }

    public function test_admin_cannot_skip_order_status_flow(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Demo',
            'phone' => '0901234567', 'address' => 'Địa chỉ demo', 'total_amount' => 100000,
            'status' => 'pending',
        ]);
        $this->actingAs($admin)->patch(route('admin.orders.status', $order), ['status' => 'completed'])
            ->assertSessionHas('error');
        $this->assertSame('pending', $order->fresh()->status);
    }

    public function test_guest_is_redirected_from_private_pages(): void
    {
        $this->get(route('cart.index'))->assertRedirect(route('login'));
        $this->get(route('orders.index'))->assertRedirect(route('login'));
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_logging_in_does_not_inherit_previous_session_cart(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->withSession(['cart' => [1 => 7]])
            ->post(route('login.store'), ['email' => $customer->email, 'password' => 'password'])
            ->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);
        $this->assertSame([], session('cart', []));
    }

    public function test_profile_update_does_not_allow_role_escalation(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)
            ->patch(route('profile.update'), [
                'name' => 'Tên cập nhật', 'email' => 'profile@example.test', 'role' => 'admin',
                'current_password' => 'password',
            ])->assertRedirect(route('profile.edit'));

        $this->assertDatabaseHas('users', [
            'id' => $customer->id, 'name' => 'Tên cập nhật',
            'email' => 'profile@example.test', 'role' => 'customer',
        ]);
    }

    public function test_profile_email_must_be_unique(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->patch(route('profile.update'), [
            'name' => 'Khách mua', 'email' => $other->email,
        ])->assertSessionHasErrors('email');
    }

    public function test_password_change_requires_current_password(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->patch(route('profile.password'), [
            'current_password' => 'wrong_password',
            'password' => 'new_password_123',
            'password_confirmation' => 'new_password_123',
        ])->assertSessionHasErrors('current_password');

        $this->patch(route('profile.password'), [
            'current_password' => 'password',
            'password' => 'new_password_123',
            'password_confirmation' => 'new_password_123',
        ])->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('new_password_123', $customer->fresh()->password));
    }

    public function test_admin_can_create_edit_and_delete_category(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin);

        $this->post(route('admin.categories.store'), [
            'name' => 'Màn hình', 'description' => 'Các thiết bị hiển thị',
        ])->assertRedirect(route('admin.categories.index'));
        $category = Category::where('slug', 'man-hinh')->firstOrFail();

        // Renaming keeps the slug: the menu and links depend on it.
        $this->put(route('admin.categories.update', $category), [
            'name' => 'Màn hình lớn', 'description' => 'Mô tả mới',
        ])->assertRedirect(route('admin.categories.index'));
        $this->assertSame('man-hinh', $category->fresh()->slug);
        $this->assertSame('Màn hình lớn', $category->fresh()->name);

        $this->delete(route('admin.categories.destroy', $category))->assertRedirect();
        $this->assertDatabaseMissing('categories', ['id' => $category->id]);
    }

    public function test_admin_cannot_delete_category_containing_products(): void
    {
        $product = $this->product();
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('admin.categories.destroy', $product->category))->assertSessionHas('error');
        $this->assertDatabaseHas('categories', ['id' => $product->category_id]);
    }

    public function test_admin_can_create_update_and_delete_product(): void
    {
        $category = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);
        $this->actingAs(User::factory()->create(['role' => 'admin']));

        $this->post(route('admin.products.store'), [
            'category_id' => $category->id, 'name' => 'Đế laptop',
            'description' => 'Đế nhôm', 'price' => 220000,
            'stock' => 7, 'is_active' => 1,
        ])->assertRedirect(route('admin.products.index'));
        $product = Product::where('slug', 'de-laptop')->firstOrFail();

        $this->put(route('admin.products.update', $product), [
            'category_id' => $category->id, 'name' => 'Đế laptop mới',
            'price' => 230000, 'stock' => 3, 'is_active' => 0,
        ])->assertRedirect(route('admin.products.index'));
        $this->assertDatabaseHas('products', [
            'id' => $product->id, 'price' => 230000,
            'stock' => 3, 'is_active' => 0, 'name' => 'Đế laptop mới', 'slug' => 'de-laptop',
        ]);

        $this->delete(route('admin.products.destroy', $product))->assertRedirect();
        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_product_validation_rejects_bad_price_and_invalid_upload(): void
    {
        $category = Category::create(['name' => 'Phụ kiện', 'slug' => 'phu-kien']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id, 'name' => 'Máy ảnh',
            'price' => -1, 'stock' => -2,
            'image' => UploadedFile::fake()->create('script.txt', 1, 'text/plain'),
            'is_active' => 1,
        ])->assertSessionHasErrors(['price', 'stock', 'image']);
        $this->assertDatabaseCount('products', 0);
    }

    public function test_product_image_upload_is_saved_to_public_disk(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Thiết bị', 'slug' => 'thiet-bi']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post(route('admin.products.store'), [
            'category_id' => $category->id, 'name' => 'Máy ảnh web',
            'price' => 400000, 'stock' => 5,
            'image' => UploadedFile::fake()->image('demo.jpg'),
            'is_active' => 1,
        ])->assertRedirect(route('admin.products.index'));

        $product = Product::where('slug', 'may-anh-web')->firstOrFail();
        $this->assertNotNull($product->image_path);
        Storage::disk('public')->assertExists($product->image_path);
    }

    public function test_product_cannot_be_deleted_while_a_pending_order_uses_it(): void
    {
        $product = $this->product();
        $buyer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Buyer',
            'phone' => '0901234567', 'address' => 'Địa chỉ',
            'total_amount' => 100000, 'status' => 'pending',
        ]);
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name,
            'quantity' => 1, 'price' => 100000, 'subtotal' => 100000,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->delete(route('admin.products.destroy', $product))->assertSessionHas('error');
        $this->assertDatabaseHas('products', ['id' => $product->id]);
    }

    public function test_customer_cannot_use_administration_actions_or_export_orders(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $category = Category::create(['name' => 'Thiết bị', 'slug' => 'thiet-bi']);
        $this->actingAs($customer)
            ->post(route('admin.products.store'), [
                'category_id' => $category->id, 'name' => 'Không được phép',
                'price' => 10000, 'stock' => 10, 'is_active' => 1,
            ])->assertForbidden();
        $this->get(route('admin.orders.export'))->assertForbidden();
        $this->assertDatabaseCount('products', 0);
    }

    public function test_filter_products_by_stock_level(): void
    {
        $low = $this->product(stock: 2);
        $category = $low->category;
        $out = Product::create([
            'category_id' => $category->id, 'name' => 'Chuột hết hàng',
            'slug' => 'chuot-het-hang', 'price' => 100000,
            'stock' => 0, 'is_active' => true,
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.products.index', ['stock' => 'out']))
            ->assertOk()->assertSee($out->name)->assertDontSee($low->name);
        $this->get(route('admin.products.index', ['stock' => 'low']))
            ->assertOk()->assertSee($low->name)->assertDontSee($out->name);
    }

    public function test_inactive_product_is_not_publicly_visible(): void
    {
        $product = $this->product();
        $product->update(['is_active' => false]);
        $this->get(route('products.show', $product->slug))->assertNotFound();
        $this->get(route('home'))->assertDontSee($product->name);
    }

    public function test_admin_can_export_filtered_orders_without_spreadsheet_injection(): void
    {
        $buyer = User::factory()->create(['role' => 'customer']);
        $pending = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => '=SUM(1,2)',
            'phone' => '0901234567', 'address' => 'Địa chỉ',
            'total_amount' => 130000, 'status' => 'pending',
        ]);
        $completed = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Hoàn tất',
            'phone' => '0901234567', 'address' => 'Địa chỉ',
            'total_amount' => 90000, 'status' => 'completed',
        ]);
        $response = $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.orders.export', ['status' => 'pending']));

        $response->assertOk();
        $this->assertStringContainsString('.csv', $response->headers->get('content-disposition'));
        $csv = $response->streamedContent();
        $this->assertStringContainsString($pending->code, $csv);
        $this->assertStringNotContainsString($completed->code, $csv);
        $this->assertStringContainsString("'=SUM(1,2)", $csv);
    }

    public function test_admin_cancel_after_confirmation_restores_stock_once(): void
    {
        $product = $this->product(stock: 6);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 3]);
        $this->post(route('checkout.store'), [
            'recipient_name' => 'Khách mua', 'phone' => '0901234567',
            'address' => 'Địa chỉ nhận hàng',
        ]);
        $order = Order::firstOrFail();
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'confirmed'])->assertSessionHas('success');
        $this->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])->assertSessionHas('success');
        $this->assertSame(6, $product->fresh()->stock);
        $this->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])->assertSessionHas('error');
        $this->assertSame(6, $product->fresh()->stock);
    }

    public function test_admin_order_flow_and_completed_revenue(): void
    {
        $buyer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Demo',
            'phone' => '0901234567', 'address' => 'Địa chỉ demo',
            'total_amount' => 250000, 'status' => 'pending',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patch(route('admin.orders.status', $order), ['status' => $status])
                ->assertSessionHas('success');
            $this->assertSame($status, $order->fresh()->status);
        }
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('250.000');
    }


    public function test_ajax_add_to_cart_updates_count_without_page_reload(): void
    {
        $product = $this->product(stock: 6);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->postJson(route('cart.add', $product), ['quantity' => 3])
            ->assertOk()->assertJson(['cart_count' => 3]);
        $this->assertSame(3, session('cart')[$product->id]);
    }

    public function test_ajax_add_to_cart_rejects_stock_overflow(): void
    {
        $product = $this->product(stock: 1);
        $this->actingAs(User::factory()->create(['role' => 'customer']))
            ->postJson(route('cart.add', $product), ['quantity' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('cart');
        $this->assertSame([], session('cart', []));
    }


    public function test_checkout_creates_initial_order_status_history(): void
    {
        $product = $this->product();
        $buyer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($buyer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->post(route('checkout.store'), [
            'recipient_name' => 'Đơn mới', 'phone' => '0901234567', 'address' => 'Địa chỉ demo',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id, 'actor_id' => $buyer->id,
            'from_status' => null, 'to_status' => 'pending',
        ]);
    }

    public function test_admin_status_changes_are_audited_and_completed_at_is_recorded(): void
    {
        $buyer = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Người nhận',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 250000, 'status' => 'pending',
        ]);
        $this->actingAs($admin);
        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patch(route('admin.orders.status', $order), ['status' => $status])
                ->assertSessionHas('success');
        }
        $this->assertNotNull($order->fresh()->completed_at);
        $this->assertSame(3, $order->statusHistories()->count());
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id, 'actor_id' => $admin->id,
            'from_status' => 'shipping', 'to_status' => 'completed',
        ]);
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Doanh thu hoàn tất theo tháng');
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Lịch sử xử lý');
    }

    public function test_invalid_transition_does_not_write_history(): void
    {
        $buyer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Người nhận',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 200000, 'status' => 'pending',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->patch(route('admin.orders.status', $order), ['status' => 'completed'])
            ->assertSessionHas('error');
        $this->assertDatabaseCount('order_status_histories', 0);
        $this->assertNull($order->fresh()->completed_at);
    }

    public function test_customer_cancellation_adds_one_history_record_only(): void
    {
        $product = $this->product(stock: 3);
        $buyer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($buyer)->post(route('cart.add', $product), ['quantity' => 1]);
        $this->post(route('checkout.store'), [
            'recipient_name' => 'Demo', 'phone' => '0901234567', 'address' => 'Địa chỉ',
        ]);
        $order = Order::firstOrFail();
        $this->patch(route('orders.cancel', $order))->assertSessionHas('success');
        $this->patch(route('orders.cancel', $order))->assertSessionHas('error');
        $this->assertSame(2, $order->statusHistories()->count());
        $this->assertDatabaseHas('order_status_histories', [
            'order_id' => $order->id, 'actor_id' => $buyer->id,
            'from_status' => 'pending', 'to_status' => 'cancelled',
        ]);
    }

    public function test_receipt_authorization_and_cod_notice(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $stranger = User::factory()->create(['role' => 'customer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::create([
            'user_id' => $owner->id, 'recipient_name' => 'Người nhận',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 200000, 'status' => 'pending',
        ]);
        $order->items()->create([
            'product_name' => 'Chuột thử nghiệm', 'price' => 200000,
            'quantity' => 1, 'subtotal' => 200000,
        ]);
        $this->get(route('orders.receipt', $order))->assertRedirect(route('login'));
        $this->actingAs($stranger)->get(route('orders.receipt', $order))->assertForbidden();
        $this->actingAs($owner)->get(route('orders.receipt', $order))
            ->assertOk()->assertSee('PHIẾU ĐƠN HÀNG')->assertSee('Chuột thử nghiệm')->assertSee('COD');
        $this->actingAs($admin)->get(route('admin.orders.receipt', $order))->assertOk();
        $this->get(route('orders.receipt', $order))->assertForbidden();
    }

    public function test_customer_order_filters_keep_user_isolation(): void
    {
        $owner = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $one = Order::create([
            'user_id' => $owner->id, 'recipient_name' => 'Đơn của tôi',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 120000, 'status' => 'pending',
        ]);
        $two = Order::create([
            'user_id' => $owner->id, 'recipient_name' => 'Đơn đã hủy',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 300000, 'status' => 'cancelled',
        ]);
        $strangerOrder = Order::create([
            'user_id' => $other->id, 'recipient_name' => 'Đơn người khác',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 400000, 'status' => 'pending',
        ]);
        $this->actingAs($owner)->get(route('orders.index', ['status' => 'pending']))
            ->assertOk()->assertSee($one->code)->assertDontSee($two->code)->assertDontSee($strangerOrder->code);
        $this->get(route('orders.index', ['q' => $two->code]))
            ->assertOk()->assertSeeText($two->code)->assertDontSeeText($one->code);
        $this->get(route('orders.index', ['status' => 'broken']))->assertSessionHasErrors('status');
    }

    public function test_admin_order_date_filters_also_apply_to_csv(): void
    {
        $buyer = User::factory()->create(['role' => 'customer']);
        $inside = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Trong khoảng',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 125000, 'status' => 'pending',
        ]);
        $outside = Order::create([
            'user_id' => $buyer->id, 'recipient_name' => 'Ngoài khoảng',
            'phone' => '0901234567', 'address' => 'Demo',
            'total_amount' => 290000, 'status' => 'pending',
        ]);
        $inside->forceFill(['created_at' => '2026-04-11 10:00:00'])->saveQuietly();
        $outside->forceFill(['created_at' => '2026-05-21 10:00:00'])->saveQuietly();
        $filters = ['date_from' => '2026-04-01', 'date_to' => '2026-04-30'];
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->get(route('admin.orders.index', $filters))
            ->assertOk()->assertSee($inside->code)->assertDontSee($outside->code);
        $csv = $this->get(route('admin.orders.export', $filters))->assertOk()->streamedContent();
        $this->assertStringContainsString($inside->code, $csv);
        $this->assertStringNotContainsString($outside->code, $csv);
        $this->get(route('admin.orders.index', [
            'date_from' => '2026-05-01', 'date_to' => '2026-04-01',
        ]))->assertSessionHasErrors('date_to');
    }


    public function test_all_demo_catalog_photos_have_original_sources_and_open_licenses(): void
    {
        $slugs = [
            'ban-phim-co-mini-68',
            'ban-phim-van-phong-khong-day',
            'ban-phim-co-rgb-tkl',
            'chuot-khong-day-silent',
            'chuot-gaming-6-nut',
            'chuot-bluetooth-dual-mode',
            'tai-nghe-chup-tai-studio',
            'tai-nghe-co-day-type-c',
            'loa-bluetooth-compact',
            'de-laptop-nhom-gap-gon',
            'cap-usb-c-100w-2m',
            'hub-usb-c-5-trong-1',
            'webcam-full-hd',
            'lot-chuot-xl',
            'o-cung-ssd-di-dong-512gb',
        ];

        foreach ($slugs as $slug) {
            $photo = \App\Support\RealProductPhotos::forSlug($slug);
            $this->assertNotNull($photo);
            $this->assertStringStartsWith('https://commons.wikimedia.org/wiki/File:', $photo['source_url']);
            $this->assertStringStartsWith('https://creativecommons.org/', $photo['license_url']);
            $this->assertFileExists(public_path('images/real-products/' . $slug . '.webp'));
        }
        $this->assertFileExists(public_path('images/real-products/hero-tech.webp'));
    }

    public function test_seeded_product_shows_real_photograph_url_without_changing_database(): void
    {
        $category = Category::create(['name' => 'Bàn phím', 'slug' => 'ban-phim']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Bàn phím cơ Mini 68',
            'slug' => 'ban-phim-co-mini-68',
            'price' => 790000,
            'stock' => 18,
            'is_active' => true,
        ]);

        $this->assertNull($product->image_path);
        $photo = \App\Support\RealProductPhotos::forSlug($product->slug);
        $this->assertNotNull($photo);
        $this->assertSame('Beautiful Mechanical Keyboard.jpg', $photo['file']);
        $this->assertStringContainsString(
            '/images/real-products/ban-phim-co-mini-68.webp', $product->image_url
        );
        $this->get(route('home'))->assertOk()->assertSee('Ảnh chụp tham khảo');
        $this->get(route('photos.credits'))->assertOk()->assertSee('Anirban Saha');
    }

    public function test_uploaded_product_image_has_priority_over_demo_artwork(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/custom-image.jpg', 'photo');
        $category = Category::create(['name' => 'Bàn phím', 'slug' => 'ban-phim']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Bàn phím cơ Mini 68',
            'slug' => 'ban-phim-co-mini-68',
            'price' => 790000,
            'stock' => 18,
            'is_active' => true,
            'image_path' => 'products/custom-image.jpg',
        ]);

        $this->assertStringContainsString(
            '/storage/products/custom-image.jpg', $product->image_url
        );
        $this->assertStringNotContainsString('Special:Redirect', $product->image_url);
    }


    public function test_missing_uploaded_image_uses_local_photo_instead_of_broken_url(): void
    {
        Storage::fake('public');
        $category = Category::create(['name' => 'Bàn phím', 'slug' => 'ban-phim']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Bàn phím cơ Mini 68',
            'slug' => 'ban-phim-co-mini-68',
            'price' => 790000,
            'stock' => 10,
            'image_path' => 'products/missing-upload.jpg',
            'is_active' => true,
        ]);

        $this->assertStringContainsString(
            '/images/real-products/ban-phim-co-mini-68.webp',
            $product->image_url
        );
    }

    public function test_admin_can_remove_uploaded_photo_and_restore_builtin_photo(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/custom-photo.jpg', 'uploaded-photo');
        $category = Category::create(['name' => 'Bàn phím', 'slug' => 'ban-phim']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Bàn phím cơ Mini 68',
            'slug' => 'ban-phim-co-mini-68',
            'price' => 790000,
            'stock' => 10,
            'image_path' => 'products/custom-photo.jpg',
            'is_active' => true,
        ]);

        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->put(route('admin.products.update', $product), [
                'name' => $product->name,
                'category_id' => $category->id,
                'price' => $product->price,
                'stock' => $product->stock,
                'is_active' => 1,
                'remove_image' => 1,
            ])
            ->assertRedirect(route('admin.products.index'));

        $this->assertNull($product->fresh()->image_path);
        Storage::disk('public')->assertMissing('products/custom-photo.jpg');
        $this->assertStringContainsString(
            '/images/real-products/ban-phim-co-mini-68.webp',
            $product->fresh()->image_url
        );
    }

    public function test_unknown_product_does_not_use_unattributed_photo_or_external_url(): void
    {
        $category = Category::create(['name' => 'Mẫu mới', 'slug' => 'mau-moi']);
        $product = Product::create([
            'category_id' => $category->id,
            'name' => 'Sản phẩm mới',
            'slug' => 'san-pham-moi',
            'price' => 200000,
            'stock' => 1,
            'is_active' => true,
        ]);

        $this->assertNull($product->image_url);
        $this->assertNull(\App\Support\RealProductPhotos::localUrl('../secret'));
    }


    public function test_modern_catalog_seeding_is_idempotent_and_does_not_overwrite_prices(): void
    {
        $this->artisan('db:seed', ['--class' => \Database\Seeders\ModernCatalogSeeder::class])->assertExitCode(0);
        $this->assertDatabaseHas('categories', ['slug' => 'dien-thoai']);
        $this->assertDatabaseHas('categories', ['slug' => 'laptop']);
        $this->assertDatabaseHas('categories', ['slug' => 'may-tinh-bang']);
        $this->assertDatabaseHas('products', ['slug' => 'iphone-16-pro-128gb']);
        $this->assertSame(17, Product::count());
        $phone = Product::where('slug', 'iphone-16-pro-128gb')->firstOrFail();
        $phone->update(['price' => 10000000, 'stock' => 2]);
        $this->artisan('db:seed', ['--class' => \Database\Seeders\ModernCatalogSeeder::class])->assertExitCode(0);
        $this->assertSame(17, Product::count());
        $this->assertSame(10000000, $phone->fresh()->price);
        $this->assertSame(2, $phone->fresh()->stock);
    }

    public function test_storefront_has_modern_category_navigation_without_demo_labels(): void
    {
        $this->artisan('db:seed', ['--class' => \Database\Seeders\ModernCatalogSeeder::class])->assertExitCode(0);
        $this->get(route('home'))->assertOk()
            ->assertSee('Điện thoại')->assertSee('Máy tính bảng')
            ->assertDontSee('Giá demo')->assertDontSee('Website demo đồ án công nghệ')->assertSee('category-tile')
            ->assertSee('iPhone 16 Pro 128GB');
        $category = Category::where('slug', 'laptop')->firstOrFail();
        $this->get(route('home', ['category' => $category->id]))
            ->assertOk()->assertSee('MacBook Air')->assertDontSee('iPhone 16 Pro 128GB');
    }

    public function test_all_modern_photo_files_have_attribution_and_exist_locally(): void
    {
        $this->artisan('db:seed', ['--class' => \Database\Seeders\ModernCatalogSeeder::class])->assertExitCode(0);
        $models = Product::whereHas('category', fn ($q) => $q->whereIn('slug', [
            'dien-thoai', 'laptop', 'may-tinh-bang', 'dong-ho-thong-minh', 'may-choi-game'
        ]))->get();
        $this->assertCount(15, $models);
        foreach ($models as $model) {
            $photo = \App\Support\RealProductPhotos::forSlug($model->slug);
            $this->assertNotNull($photo, 'Missing photo attribution for product slug: ' . $model->slug);
            $this->assertNotEmpty($photo['author']);
            $this->assertFileExists(public_path('images/real-products/' . $model->slug . '.webp'));
        }
    }


    public function test_checkout_sends_order_confirmation_to_account_email(): void
    {
        Mail::fake();
        $product = $this->product(stock: 4, price: 250000);
        $buyer = User::factory()->create(['role' => 'customer', 'email' => 'client@example.test']);
        $this->actingAs($buyer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->post(route('checkout.store'), [
            'recipient_name' => 'Người nhận demo',
            'phone' => '0901234567',
            'address' => 'Số 1, Đường demo, TP.HCM',
        ])->assertRedirect();

        $order = Order::firstOrFail();
        Mail::assertQueued(OrderUpdateMail::class, function (OrderUpdateMail $mail) use ($buyer, $order): bool {
            return $mail->hasTo($buyer->email)
                && $mail->previousStatus === null
                && $mail->order->id === $order->id
                && $mail->order->items->first()->quantity === 2
                && str_contains($mail->envelope()->subject, $order->code);
        });
        Mail::assertQueuedCount(1);
        $this->assertSame(2, $product->fresh()->stock);
    }

    public function test_admin_valid_status_transitions_send_one_email_each(): void
    {
        Mail::fake();
        $customer = User::factory()->create(['role' => 'customer', 'email' => 'customer@example.test']);
        $admin = User::factory()->create(['role' => 'admin']);
        $order = Order::create([
            'user_id' => $customer->id,
            'recipient_name' => 'Người nhận', 'phone' => '0901234567',
            'address' => 'Số 1', 'total_amount' => 230000,
            'status' => 'pending',
        ]);

        $this->actingAs($admin);
        foreach (['confirmed', 'shipping', 'completed'] as $status) {
            $this->patch(route('admin.orders.status', $order), ['status' => $status])
                ->assertSessionHas('success');
        }

        Mail::assertQueuedCount(3);
        foreach ([['pending', 'confirmed'], ['confirmed', 'shipping'], ['shipping', 'completed']] as [$from, $to]) {
            Mail::assertQueued(OrderUpdateMail::class, fn (OrderUpdateMail $mail) =>
                $mail->hasTo($customer->email)
                && $mail->previousStatus === $from
                && $mail->order->status === $to
            );
        }
        $this->assertNotNull($order->fresh()->completed_at);
    }

    public function test_admin_cancellation_sends_customer_email_but_rejected_transition_does_not(): void
    {
        Mail::fake();
        $customer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $customer->id,
            'recipient_name' => 'Demo', 'phone' => '0901234567',
            'address' => 'Địa chỉ', 'total_amount' => 250000,
            'status' => 'pending',
        ]);
        $this->actingAs(User::factory()->create(['role' => 'admin']));
        $this->patch(route('admin.orders.status', $order), ['status' => 'completed'])
            ->assertSessionHas('error');
        Mail::assertNothingOutgoing();
        $this->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHas('success');
        Mail::assertQueuedCount(1);
        Mail::assertQueued(OrderUpdateMail::class, fn (OrderUpdateMail $mail) =>
            $mail->previousStatus === 'pending'
            && $mail->order->status === 'cancelled'
            && $mail->hasTo($customer->email)
        );
        $this->patch(route('admin.orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHas('error');
        Mail::assertQueuedCount(1);
    }

    public function test_customer_cancellation_emails_only_once(): void
    {
        Mail::fake();
        $product = $this->product(stock: 5);
        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->post(route('checkout.store'), [
            'recipient_name' => 'Khách demo', 'phone' => '0901234567',
            'address' => 'Số 10',
        ])->assertRedirect();
        $order = Order::firstOrFail();
        Mail::assertQueuedCount(1);

        $this->patch(route('orders.cancel', $order))->assertSessionHas('success');
        Mail::assertQueuedCount(2);
        Mail::assertQueued(OrderUpdateMail::class, fn (OrderUpdateMail $mail) =>
            $mail->previousStatus === 'pending'
            && $mail->order->status === 'cancelled'
            && $mail->hasTo($customer->email)
        );
        $this->patch(route('orders.cancel', $order))->assertSessionHas('error');
        Mail::assertQueuedCount(2);
        $this->assertSame(5, $product->fresh()->stock);
    }

    public function test_smtp_failure_does_not_undo_checkout_or_inventory(): void
    {
        $product = $this->product(stock: 5, price: 120000);
        $customer = User::factory()->create(['role' => 'customer']);
        Mail::shouldReceive('to')->once()->andThrow(new \RuntimeException('SMTP temporarily unreachable'));
        $this->actingAs($customer)->post(route('cart.add', $product), ['quantity' => 2]);
        $this->post(route('checkout.store'), [
            'recipient_name' => 'Demo',
            'phone' => '0901234567',
            'address' => 'Địa chỉ khách hàng',
        ])->assertSessionHas('success');

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(3, $product->fresh()->stock);
        $this->assertSame('pending', Order::firstOrFail()->status);
    }

    public function test_invalid_email_address_is_not_used_for_order_notifications(): void
    {
        Mail::fake();
        $customer = User::factory()->create([
            'role' => 'customer',
            'email' => 'broken-email',
        ]);
        $order = Order::create([
            'user_id' => $customer->id, 'recipient_name' => 'Demo',
            'phone' => '0901234567', 'address' => 'Địa chỉ',
            'total_amount' => 150000, 'status' => 'pending',
        ]);
        $this->assertFalse(app(\App\Services\OrderEmailService::class)->send($order));
        Mail::assertNothingOutgoing();
    }

    public function test_mail_test_command_requires_smtp_transport(): void
    {
        config(['mail.default' => 'array']);
        $this->artisan('openshop:mail-test')->assertExitCode(1);
    }


    public function test_email_html_template_renders_actual_order_contents(): void
    {
        $buyer = User::factory()->create(['role' => 'customer']);
        $order = Order::create([
            'user_id' => $buyer->id,
            'recipient_name' => 'Khách nhận hàng',
            'phone' => '0901234567',
            'address' => 'Địa chỉ giao hàng',
            'total_amount' => 500000,
            'status' => 'pending',
        ]);
        $order->items()->create([
            'product_name' => 'Bàn phím cơ kiểm thử',
            'price' => 250000,
            'quantity' => 2,
            'subtotal' => 500000,
        ]);

        $confirmation = new OrderUpdateMail($order);
        $html = $confirmation->render();
        $this->assertStringContainsString('Đặt hàng thành công', $html);
        $this->assertStringContainsString('Bàn phím cơ kiểm thử', $html);
        $this->assertStringContainsString($order->code, $html);
        $this->assertStringContainsString('500.000', $html);
        $this->assertSame('emails.order-update-text', $confirmation->content()->text);

        $order->update(['status' => 'confirmed']);
        $statusMail = new OrderUpdateMail($order->fresh(), 'pending');
        $this->assertStringContainsString('Cập nhật trạng thái', $statusMail->render());
        $this->assertStringContainsString('Đã xác nhận', $statusMail->render());
    }


    public function test_mail_diagnostics_classifies_gmail_auth_error_without_leaking_credentials(): void
    {
        config(['mail.default' => 'smtp']);
        \Illuminate\Support\Facades\Mail::shouldReceive('raw')->once()->andThrow(
            new \Symfony\Component\Mailer\Exception\TransportException(
                'Failed to authenticate 535 - sensitive-test-secret-is-not-real'
            )
        );

        $this->artisan('openshop:mail-test')
            ->expectsOutputToContain('Gmail tu choi xac thuc SMTP')
            ->assertExitCode(1);
    }

    public function test_mail_diagnostics_classifies_tls_certificate_error(): void
    {
        config(['mail.default' => 'smtp']);
        \Illuminate\Support\Facades\Mail::shouldReceive('raw')->once()->andThrow(
            new \Symfony\Component\Mailer\Exception\TransportException(
                'stream_socket_enable_crypto(): certificate verify failed'
            )
        );

        $this->artisan('openshop:mail-test')
            ->expectsOutputToContain('chung chi TLS/SSL')
            ->assertExitCode(1);
    }


    public function test_admin_product_table_has_fixed_thumbnail_and_wrapping_layout(): void
    {
        $product = $this->product(stock: 8);
        $product->update(['name' => 'Tên sản phẩm công nghệ siêu dài để kiểm tra không bị chồng chữ giữa các cột']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)
            ->get(route('admin.products.index'))
            ->assertOk()
            ->assertSee('admin-products-table')
            ->assertSee('admin-products-scroll')
            ->assertSee('admin-product-cell')
            ->assertSee('admin-thumbnail')
            ->assertSee($product->name);
    }

}
