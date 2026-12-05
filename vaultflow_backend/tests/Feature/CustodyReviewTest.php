<?php
declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Models\FinancialDocument;
use App\Models\DocumentExtraction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

final class CustodyReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_combined_statement_requires_explicit_independent_custody_review(): void
    {
        $owner = User::factory()->create();
        Sanctum::actingAs($owner, ['*']);
        $text = "Trade Republic\nStatement\nPeriod: 2035-01-01 - 2035-01-31\nCurrency: EUR\nOpening balance: 10.00\nClosing balance: 11.00\nTotal credits: 1.00\nTotal debits: 0.00\n2035-01-02|interest|Synthetic interest|1.00|11.00||";
        $id = $this->postJson('/api/v1/documents', ['file'=>UploadedFile::fake()->createWithContent('test.txt',$text)])->assertOk()->json('data.id');
        $url = '/api/v1/documents/'.$id;
        $this->postJson($url.'/process')->assertOk();
        // Synthetic combined extraction fixture; real positioned PDF parsing is covered separately.
        $extraction = DocumentExtraction::query()->where('financial_document_id',$id)->firstOrFail();
        $payload = $extraction->payload;
        $payload['fields']['custody'] = ['currency'=>'EUR','valuation_date'=>'2035-01-31','total_value_minor'=>2500,
            'positions'=>[['isin'=>'XS0000000001','quantity'=>'0.125','value_minor'=>2500,'page'=>2,'row'=>4,'y'=>50]]];
        $payload['warnings'][] = 'custody_requires_separate_review';
        $extraction->payload = $payload;
        $extraction->save();
        $this->postJson($url.'/review',['revision'=>1,'decision'=>'confirm'])->assertUnprocessable();
        $this->postJson($url.'/review',['revision'=>1,'decision'=>'confirm','corrections'=>['closingMinor'=>1100]])->assertUnprocessable();
        $custody = ['valuation_date'=>'2035-01-31','total_value_minor'=>2500,
            'positions'=>[['isin'=>'XS0000000001','quantity'=>'0.125','value_minor'=>2500]]];
        $bad = $custody;
        $bad['total_value_minor'] = 2400;
        $this->postJson($url.'/review',['revision'=>1,'decision'=>'confirm','corrections'=>['cash'=>[],'custody'=>$bad]])->assertUnprocessable();
        $this->postJson($url.'/review',['revision'=>1,'decision'=>'confirm','corrections'=>['cash'=>[],'custody'=>$custody]])
            ->assertOk()->assertJsonPath('data.status','validated');
        $this->assertSame($payload,$extraction->refresh()->payload);
        $this->assertDatabaseCount('transactions',0);
        $this->assertDatabaseCount('payslips',0);
    }
}
