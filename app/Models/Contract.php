<?php

namespace App\Models;

use App\Models\Traits\HasActivityLog;
use App\Models\Traits\HasCompanyAccess;
use App\Models\Traits\HasDeletedBy;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Contract extends Model
{

    protected $table = 'contracts';

    use HasFactory, SoftDeletes, HasActivityLog, HasDeletedBy, HasCompanyAccess;


    protected $fillable = [
        'project_code',
        'project_number',
        'company_id',
        'vendor_id',
        'contract_type_id',
        'contact_person',
        'contact_number',
        'area_id',
        'locality_id',
        'property_id',
        'is_vendor_contract_uploaded',
        'is_rdc',
        'is_scope_generated',
        'contract_status',
        'tenant_id',
        'is_aknowledgement_uploaded',
        'is_cheque_copy_uploaded',
        'parent_contract_id',
        'contract_renewal_status',
        'renewal_count',
        'renewal_date',
        'renewed_by',
        'added_by',
        'updated_by',
        'approved_by',
        'deleted_by',
        'scope_generated_by',
        'rejected_reason',
        'is_agreement_added',
        'has_agreement',
        'renew_reject_status',
        'renew_reject_reason',
        'renew_rejected_by',
        'contract_rejected_by',
        'rejected_date',
        'approved_date',
        'is_acknowledgement_released',
        'acknowledgement_released_date',
        'acknowledgement_released_by',
        'terminated_date',
        'terminated_reason',
        'terminated_by',
        'balance_amount',
        'balance_received',
        'indirect_company_id',
        'indirect_contract_id',
        'indirect_status',
        'is_indirect_contract',
        'signed_by',
        'signed_at'
    ];

    public function property()
    {
        return $this->belongsTo(Property::class);
    }

    public function company()
    {
        return $this->belongsTo(Company::class);
    }
    public function indirectCompany()
    {
        return $this->belongsTo(Company::class, 'indirect_company_id', 'id');
    }

    public function indirectContract()
    {
        return $this->belongsTo(Contract::class, 'indirect_contract_id', 'id');
    }

    public function vendor()
    {
        return $this->belongsTo(Vendor::class);
    }

    public function locality()
    {
        return $this->belongsTo(Locality::class);
    }

    public function area()
    {
        return $this->belongsTo(Area::class);
    }

    public function contract_type()
    {
        return $this->belongsTo(ContractType::class);
    }
    public function contract_detail()
    {
        return $this->hasOne(ContractDetail::class, 'contract_id', 'id');
    }
    public function contract_unit()
    {
        return $this->hasOne(ContractUnit::class, 'contract_id', 'id');
    }
    public function contract_rentals()
    {
        return $this->hasOne(ContractRental::class, 'contract_id', 'id');
    }
    public function contract_documents()
    {
        return $this->hasMany(ContractDocument::class, 'contract_id', 'id');
    }
    public function contract_otc()
    {
        return $this->hasOne(ContractOtc::class, 'contract_id', 'id');
    }
    public function contract_payments()
    {
        return $this->hasOne(ContractPayment::class, 'contract_id', 'id');
    }
    public function contract_payment_details()
    {
        return $this->hasMany(ContractPaymentDetail::class, 'contract_id', 'id');
    }
    public function contract_subunit_details()
    {
        return $this->hasMany(ContractSubunitDetail::class, 'contract_id', 'id');
    }
    public function contract_unit_details()
    {
        return $this->hasMany(ContractUnitDetail::class, 'contract_id', 'id');
    }
    public function contract_payment_receivables()
    {
        return $this->hasMany(ContractPaymentReceivable::class, 'contract_id', 'id');
    }

    public function parent()
    {
        return $this->belongsTo(Contract::class, 'parent_contract_id', 'id');
    }

    public function children()
    {
        return $this->hasMany(Contract::class, 'parent_contract_id', 'id');
    }

    public function contract_scope()
    {
        return $this->hasOne(ContractScope::class, 'contract_id', 'id');
    }

    public function user()
    {
        return $this->belongsTo(
            [User::class, 'renewed_by', 'id'],
            [User::class, 'added_by', 'id'],
            [User::class, 'updated_by', 'id'],
            [User::class, 'approved_by', 'id'],
            [User::class, 'deleted_by', 'id'],
            [User::class, 'scope_generated_by', 'id'],
        );
    }


    protected static function booted()
    {
        static::deleting(function ($contract) {

            $userId = auth()->id();

            // hasOne relations
            $hasOneRelations = [
                'contract_detail',
                'contract_unit',
                'contract_rentals',
                'contract_otc',
                'contract_payments'
            ];

            // hasMany relations
            $hasManyRelations = [
                'contract_documents',
                'contract_payment_receivables',
                'contract_payment_details',
                'contract_subunit_details',
                'contract_unit_details',
            ];

            if (!$contract->isForceDeleting()) {
                // Soft delete hasOne
                foreach ($hasOneRelations as $relation) {
                    $related = $contract->$relation;

                    if ($related) {
                        if ($userId) {
                            $related->update(['deleted_by' => $userId]);
                        }
                        $related->delete();
                    }
                }

                // // Soft delete hasMany
                // foreach ($hasManyRelations as $relation) {
                //     foreach ($contract->$relation as $related) {
                //         $related->update(['deleted_by' => $userId]);
                //         $related->delete();
                //     }
                // }
                foreach ($hasManyRelations as $relation) {
                    $relatedCollection = $contract->$relation;

                    // Update all related records' deleted_by safely
                    $relatedCollection->each(function ($related) use ($userId) {
                        $related->update(['deleted_by' => $userId]);
                        $related->delete();
                    });
                }
            } else {
                // Force delete
                foreach (array_merge($hasOneRelations, $hasManyRelations) as $relation) {
                    $contract->$relation()->withTrashed()->forceDelete();
                }
            }
        });

        static::restoring(function ($contract) {
            $relations = [
                'contract_detail',
                'contract_unit',
                'contract_rentals',
                'contract_documents',
                'contract_otc',
                'contract_payments',
                'contract_payment_receivables',
                'contract_payment_details',
                'contract_subunit_details',
                'contract_unit_details'
            ];

            foreach ($relations as $relation) {
                $contract->$relation()->withTrashed()->restore();
            }
        });
    }

    public function agreements()
    {
        return $this->hasMany(Agreement::class);
    }

    public function setAcknowledgementReleasedDateAttribute($value)
    {
        $this->attributes['acknowledgement_released_date'] = Carbon::parse($value)->format('Y-m-d');
    }

    public function getAcknowledgementReleasedDateAttribute($value)
    {
        return Carbon::parse($value)->format('d-m-Y');
    }

    public function setTerminatedDateAttribute($value)
    {
        $this->attributes['terminated_date'] = Carbon::parse($value)->format('Y-m-d');
    }
    public function addedBy()
    {
        return $this->belongsTo(User::class, 'added_by');
    }
    public function scopeVendorUpload($query, $value)
    {
        if ($value === 'uploaded') {
            return $query->where('contracts.is_vendor_contract_uploaded', 1);
        }
        if ($value === 'pending') {
            return $query->where(function ($q) {
                $q->where('contracts.is_vendor_contract_uploaded', 0)
                    ->orWhereNull('contracts.is_vendor_contract_uploaded');
            });
        }
        return $query;
    }

    public function scopeSignedStatus($query, $value)
    {
        if ($value === 'signed') {
            return $query->whereNotNull('contracts.signed_at');
        }
        if ($value === 'not_signed') {
            return $query->whereNull('contracts.signed_at');
        }
        return $query;
    }
    public function scopeAgreementStatus($query, $value)
    {
        if (!in_array($value, ['added', 'not_added'])) {
            return $query;
        }


        $query->where(function ($q) {
            $q->where('contracts.is_vendor_contract_uploaded', 1)
                ->orWhere(function ($q2) {
                    $q2->where('contracts.is_vendor_contract_uploaded', 0)
                        ->where('contracts.is_rdc', 1);
                });
        });

        if ($value === 'added') {
            return $query->where('contracts.is_agreement_added', 1);
        }

        return $query->where(function ($q) {
            $q->where('contracts.is_agreement_added', 0)
                ->orWhereNull('contracts.is_agreement_added');
        });
    }
    public function tenant()
    {
        return $this->belongsTo(AgreementTenant::class, 'tenant_id');
    }
}
