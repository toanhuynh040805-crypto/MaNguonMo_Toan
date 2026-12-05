<?php
namespace Tests\Feature;
use App\Models\Category;
use App\Models\Product;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShoppingAssistantTest extends TestCase
{
    use RefreshDatabase;
    private function product(string $name, int $price, bool $active=true): Product
    {
        $cat=Category::firstOrCreate(['slug'=>'dien-thoai'],['name'=>'Điện thoại']);
        return Product::create(['category_id'=>$cat->id,'name'=>$name,'slug'=>\Illuminate\Support\Str::slug($name),'price'=>$price,'stock'=>4,'is_active'=>$active]);
    }
    public function test_budget_and_hidden_product(): void
    {
        config(['services.gemini.key'=>null]);
        $this->product('Phone A',8000000);$this->product('Phone B',12000000);$this->product('Hidden',3000000,false);
        $this->postJson(route('chatbot.ask'),['message'=>'Điện thoại dưới 10 triệu'])->assertOk()->assertJsonPath('mode','local')->assertJsonCount(1,'products')->assertJsonPath('products.0.name','Phone A');
    }
    public function test_ai_can_only_rank_known_products(): void
    {
        $p=$this->product('Phone A',8000000);
        config(['services.gemini.key'=>'fake-key','services.gemini.model'=>'test-model']);
        Http::fake(['generativelanguage.googleapis.com/*'=>Http::response(['candidates'=>[['content'=>['parts'=>[['text'=>json_encode([99999,$p->id])]]]]]],200)]);
        $this->postJson(route('chatbot.ask'),['message'=>'Điện thoại dưới 10 triệu'])->assertOk()->assertJsonPath('mode','ai')->assertJsonCount(1,'products')->assertJsonPath('products.0.price',8000000);
    }
    public function test_ai_failure_falls_back(): void
    {
        $this->product('Phone A',8000000);
        config(['services.gemini.key'=>'fake-key','services.gemini.model'=>'test-model']);
        Http::fake(['generativelanguage.googleapis.com/*'=>Http::response([],503)]);
        $this->postJson(route('chatbot.ask'),['message'=>'Điện thoại'])->assertOk()->assertJsonPath('mode','local')->assertJsonCount(1,'products');
    }
    public function test_customer_cannot_read_another_order(): void
    {
        $owner=User::factory()->create(['role'=>'customer']);$other=User::factory()->create(['role'=>'customer']);
        $order=Order::create(['user_id'=>$owner->id,'recipient_name'=>'Demo','phone'=>'0901234567','address'=>'Demo','total_amount'=>100000,'status'=>'shipping']);
        Http::fake();
        $this->actingAs($other)->postJson(route('chatbot.ask'),['message'=>'Tra cứu '.$order->code])->assertOk()->assertJsonPath('reply','Không tìm thấy đơn hàng trong tài khoản của bạn.');
        Http::assertNothingSent();
    }
    public function test_admin_page_requires_admin(): void
    {
        $this->actingAs(User::factory()->create(['role'=>'customer']))->get(route('admin.chatbot.index'))->assertForbidden();
        $this->actingAs(User::factory()->create(['role'=>'admin']))->get(route('admin.chatbot.index'))->assertOk();
    }

    public function test_two_point_five_million_budget_is_supported(): void
    {
        config(['services.gemini.key' => null]);
        $this->product('Smartphone giá nhỏ', 2400000);
        $this->product('Smartphone giá lớn', 2600000);

        $this->postJson(route('chatbot.ask'), ['message' => 'điện thoại dưới 2tr5'])
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Smartphone giá nhỏ');
    }

    public function test_out_of_stock_search_is_distinct_from_available_search(): void
    {
        config(['services.gemini.key' => null]);
        $this->product('Phone còn hàng', 4000000);
        $out = $this->product('Phone hết hàng', 3000000);
        $out->update(['stock' => 0]);

        $this->postJson(route('chatbot.ask'), ['message' => 'điện thoại còn hàng'])
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Phone còn hàng');

        $this->postJson(route('chatbot.ask'), ['message' => 'điện thoại hết hàng'])
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'Phone hết hàng');
    }

    public function test_follow_up_keeps_category_and_brand_in_customer_session(): void
    {
        config(['services.gemini.key' => null]);
        $this->product('iPhone mẫu rẻ', 8000000);
        $this->product('Samsung mẫu rẻ', 7000000);

        $this->postJson(route('chatbot.ask'), ['message' => 'iPhone dưới 10 triệu'])
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'iPhone mẫu rẻ');

        $this->postJson(route('chatbot.ask'), ['message' => 'rẻ hơn'])
            ->assertOk()
            ->assertJsonCount(1, 'products')
            ->assertJsonPath('products.0.name', 'iPhone mẫu rẻ');
    }

    public function test_comparison_returns_at_most_two_real_products(): void
    {
        config(['services.gemini.key' => null]);
        $this->product('Phone one', 2000000);
        $this->product('Phone two', 3000000);
        $this->product('Phone three', 4000000);

        $this->postJson(route('chatbot.ask'), ['message' => 'so sánh điện thoại'])
            ->assertOk()
            ->assertJsonCount(2, 'products');
    }

    public function test_no_ai_key_never_calls_external_api(): void
    {
        $this->product('Phone A', 8000000);
        config(['services.gemini.key' => null]);
        Http::fake();

        $this->postJson(route('chatbot.ask'), ['message' => 'điện thoại dưới 10 triệu'])
            ->assertOk()->assertJsonPath('mode', 'local');

        Http::assertNothingSent();
    }

    public function test_reset_clears_chat_session_without_touching_catalog(): void
    {
        config(['services.gemini.key' => null]);
        $this->product('iPhone mẫu thử', 8000000);
        $this->postJson(route('chatbot.ask'), ['message' => 'iPhone dưới 10 triệu'])->assertOk();
        $this->deleteJson(route('chatbot.reset'))->assertOk()->assertJsonPath('ok', true);
        $this->postJson(route('chatbot.ask'), ['message' => 'rẻ hơn'])->assertOk();
    }

    public function test_invalid_ai_ids_cannot_create_fake_products(): void
    {
        $this->product('Phone A', 8000000);
        config(['services.gemini.key' => 'fake-key', 'services.gemini.model' => 'test-model']);
        Http::fake(['generativelanguage.googleapis.com/*' => Http::response([
            'candidates' => [['content' => ['parts' => [['text' => '[987654321]']]]]],
        ], 200)]);

        $this->postJson(route('chatbot.ask'), ['message' => 'điện thoại'])
            ->assertOk()
            ->assertJsonPath('mode', 'local')
            ->assertJsonCount(1, 'products');
    }

    public function test_chatbot_rejects_blank_message_and_long_message(): void
    {
        $this->postJson(route('chatbot.ask'), ['message' => '   '])->assertStatus(422);
        $this->postJson(route('chatbot.ask'), ['message' => str_repeat('x', 501)])->assertStatus(422);
    }

    public function test_greeting_and_cod_faq_do_not_call_ai(): void
    {
        config(['services.gemini.key' => 'fake-key']);
        Http::fake();
        $this->postJson(route('chatbot.ask'), ['message' => 'Xin chào'])->assertOk()->assertJsonCount(0, 'products');
        $this->postJson(route('chatbot.ask'), ['message' => 'thanh toán COD'])->assertOk()->assertJsonCount(0, 'products');
        Http::assertNothingSent();
    }

}
