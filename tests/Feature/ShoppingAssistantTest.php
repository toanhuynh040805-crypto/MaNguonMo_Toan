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
}
