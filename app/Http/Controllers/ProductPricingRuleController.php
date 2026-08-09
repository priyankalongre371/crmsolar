<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Models\Product;
use App\Models\ProductPricingRule;
use Illuminate\Http\Request;

class ProductPricingRuleController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.pricingManagement';

        $this->middleware(function ($request, $next) {
            abort_403(!in_array('products', $this->user->modules));

            return $next($request);
        });
    }

    public function index()
    {
        abort_403(user()->permission('manage_pricing_rules') !== 'all');

        $this->rules = ProductPricingRule::with('product')->latest()->get();
        $this->products = Product::orderBy('name')->get();

        return view('product-pricing-rules.index', $this->data);
    }

    public function store(Request $request)
    {
        abort_403(user()->permission('manage_pricing_rules') !== 'all');

        $data = $this->validatedData($request);
        $data['company_id'] = company()->id;
        $data['added_by'] = user()->id;
        $data['last_updated_by'] = user()->id;

        ProductPricingRule::create($data);

        return Reply::successWithData(__('messages.recordSaved'), ['redirectUrl' => route('product-pricing-rules.index')]);
    }

    public function update(Request $request, ProductPricingRule $productPricingRule)
    {
        abort_403(user()->permission('manage_pricing_rules') !== 'all');

        $data = $this->validatedData($request);
        $data['last_updated_by'] = user()->id;

        $productPricingRule->update($data);

        return Reply::successWithData(__('messages.updateSuccess'), ['redirectUrl' => route('product-pricing-rules.index')]);
    }

    public function destroy(ProductPricingRule $productPricingRule)
    {
        abort_403(user()->permission('manage_pricing_rules') !== 'all');

        $productPricingRule->delete();

        return Reply::successWithData(__('messages.deleteSuccess'), ['redirectUrl' => route('product-pricing-rules.index')]);
    }

    private function validatedData(Request $request): array
    {
        $request->merge([
            'valid_from' => $request->valid_from ? companyToYmd($request->valid_from) : null,
            'valid_to' => $request->valid_to ? companyToYmd($request->valid_to) : null,
        ]);

        return $request->validate([
            'product_id' => 'required|exists:products,id',
            'price_list_name' => 'required|string|max:191',
            'min_quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'valid_from' => 'nullable|date',
            'valid_to' => 'nullable|date|after_or_equal:valid_from',
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:2000',
        ]);
    }
}
