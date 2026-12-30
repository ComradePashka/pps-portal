<?php

namespace App\Http\Controllers\Portal;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\PostStatus;
use App\Http\Controllers\Portal\Admin\AdminController;
use App\Models\Brand;
use App\Models\BrandInvitation;
use App\Models\BrandMember;
use Illuminate\Http\Request;
use Inertia\Response;

/**
 * The first page of a Brand's admin panel, and its team.
 */
class WorkspaceController extends AdminController
{
    public function show(Request $request, Brand $brand): Response
    {
        return $this->render('Overview', $brand, [
            'attention' => ! $request->user()->can('manage', $brand) ? null : [
                'inquiries' => $brand->inquiries()->where('status', InquiryStatus::New)->count(),
                'unpaid' => $brand->orders()->where('status', OrderStatus::Pending)->count(),
                'toSend' => $brand->orders()->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing])->count(),
                'failedPosts' => $brand->posts()->where('status', PostStatus::Failed)->count(),
            ],
        ]);
    }

    public function team(Brand $brand): Response
    {
        return $this->render('Team', $brand, [
            'members' => $brand->members()->active()->with('user')->get()
                ->map(fn (BrandMember $member): array => ['name' => $member->user->name, 'email' => $member->user->email]),
            'invitations' => $brand->invitations()->pending()->get()
                ->map(fn (BrandInvitation $invitation): array => ['email' => $invitation->email]),
        ]);
    }
}
