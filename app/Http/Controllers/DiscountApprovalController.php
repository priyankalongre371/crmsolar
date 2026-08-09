<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Models\Estimate;
use App\Models\Proposal;
use Illuminate\Database\Eloquent\Model;

class DiscountApprovalController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.discountApprovals';

        $this->middleware(function ($request, $next) {
            abort_403(!$this->canApproveDiscounts());

            return $next($request);
        });
    }

    public function index()
    {
        $this->estimates = Estimate::with('client')
            ->where('discount_approval_status', 'pending')
            ->latest()
            ->get();

        $this->proposals = Proposal::with('deal.contact')
            ->where('discount_approval_status', 'pending')
            ->latest()
            ->get();

        return view('discount-approvals.index', $this->data);
    }

    public function approve(string $type, int $id)
    {
        $record = $this->record($type, $id);
        $record->discount_approval_status = 'approved';
        $record->discount_approved_by = user()->id;
        $record->save();

        return Reply::successWithData(__('messages.updateSuccess'), ['redirectUrl' => route('discount-approvals.index')]);
    }

    public function reject(string $type, int $id)
    {
        $record = $this->record($type, $id);
        $record->discount_approval_status = 'rejected';
        $record->discount_approved_by = user()->id;
        $record->save();

        return Reply::successWithData(__('messages.updateSuccess'), ['redirectUrl' => route('discount-approvals.index')]);
    }

    private function record(string $type, int $id): Model
    {
        abort_if(!in_array($type, ['estimate', 'proposal']), 404);

        return $type === 'estimate'
            ? Estimate::findOrFail($id)
            : Proposal::findOrFail($id);
    }

    private function canApproveDiscounts(): bool
    {
        return in_array('admin', user_roles())
            || in_array('sales-manager', user_roles())
            || user()->permission('manage_discount_approvals') === 'all';
    }
}
