<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\UserPermission;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $modules = getModuleArray();

        foreach ($modules as $module) {
            $parent = Permission::updateOrCreate([
                'permission_name' => ucfirst($module),
                'parent_id' => null
            ]);

            if ($module == 'finance') {
                $subModule = ['payout', 'payable_cheque_clearing', 'receivable_cheque_clearing', 'receivable_loss_discount_revert', 'payable_discount_revert', 'add_excess', 'add_loss_or_discount', 'delete-allocation'];
            } elseif ($module == 'report') {
                $subModule = [
                    'view',
                    'payable_report',
                    'inventory_report',
                    'occupancy_report',
                    'project_report',
                    'receivable_report',
                    'payout_report',
                    'investment_report',
                ];
            } else {
                $subModule = ['add', 'view', 'edit', 'delete'];
                if (in_array($module, ['contract'])) {
                    $subModule[] = 'approve';
                    $subModule[] = 'reject';
                    $subModule[] = 'document_upload';
                    $subModule[] = 'renew';
                    $subModule[] = 'send_for_approval';
                    $subModule[] = 'sign_after_approval';
                    $subModule[] = 'terminate';
                    $subModule[] = 'edit_after_approval';
                }

                if (in_array($module, ['agreement'])) {
                    $subModule[] = 'terminate';
                    $subModule[] = 'invoice_upload';
                    $subModule[] = 'document_upload';
                    $subModule[] = 'agreement_view';
                    $subModule[] = 'renew';
                    $subModule[] = 'rent_split';
                }

                if (in_array($module, ['investment'])) {
                    $subModule[] = 'terminate';
                    $subModule[] = 'submit_pending';
                    $subModule[] = 'referrals';
                    $subModule[] = 'soa';
                    $subModule[] = 'renew';
                    $subModule[] = 'notify_investor';
                }
                if (in_array($module, ['tenant-registration'])) {
                    $subModule[] = 'approve';
                    $subModule[] = 'reject';
                    $subModule[] = 'make-agreement';
                    $subModule[] = 'send-for-approval';
                }
                if (in_array($module, ['invoice'])) {
                    $subModule[] = 'approve';
                    $subModule[] = 'admin-view';
                }
                if (in_array($module, ['investor'])) {
                    $subModule[] = 'withdrawal';
                    $subModule[] = 'withdrawal-approve';
                    $subModule[] = 'withdrawal-delete';
                    $subModule[] = 'novation';
                }
                if (in_array($module, ['leads'])) {
                    $subModule[] = 'assign';
                    $subModule[] = 'convert';
                    $subModule[] = 'approve';
                    $subModule[] = 'reject';
                    $subModule[] = 'comment_add';
                    $subModule[] = 'approved_list';
                }
                if (in_array($module, ['locality'])) {
                    $subModule[] = 'location_pricing';
                }
                if (in_array($module, ['property'])) {
                    $subModule[] = 'makani_verification';
                }
            }

            foreach ($subModule as $action) {
                Permission::updateOrCreate([
                    'permission_name' => "{$module}.{$action}",
                    'parent_id' => $parent->id
                ]);
            }
        }
    }
}
