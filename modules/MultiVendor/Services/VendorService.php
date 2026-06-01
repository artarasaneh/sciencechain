<?php

namespace Modules\MultiVendor\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\MultiVendor\Events\VendorApproved;
use Modules\MultiVendor\Events\VendorRejected;
use Modules\MultiVendor\Events\VendorSuspended;
use Modules\MultiVendor\Models\Vendor;

class VendorService
{
    /**
     * ثبت‌نام درخواست فروشندگی توسط کاربر
     *
     * @param array<string,mixed> $data
     */
    public function register(int $userId, array $data): Vendor
    {
        if (Vendor::where('user_id', $userId)->exists()) {
            throw new \RuntimeException('این کاربر قبلاً درخواست فروشندگی داده است.');
        }

        $slug = $this->uniqueSlug($data['shop_name']);

        return DB::transaction(function () use ($userId, $data, $slug) {
            $vendor = Vendor::create([
                'user_id'           => $userId,
                'shop_name'         => $data['shop_name'],
                'slug'              => $slug,
                'description'       => $data['description']        ?? null,
                'short_description' => $data['short_description']  ?? null,
                'phone'             => $data['phone']              ?? null,
                'email'             => $data['email']              ?? null,
                'website'           => $data['website']            ?? null,
                'address'           => $data['address']            ?? null,
                'status'            => Vendor::STATUS_PENDING,
            ]);

            // آپلود مدارک
            if (! empty($data['documents'])) {
                $this->uploadDocuments($vendor, $data['documents']);
            }

            return $vendor;
        });
    }

    /**
     * تایید فروشنده توسط ادمین
     */
    public function approve(Vendor $vendor): Vendor
    {
        $vendor->update([
            'status'      => Vendor::STATUS_ACTIVE,
            'is_verified' => true,
            'verified_at' => now(),
        ]);

        event(new VendorApproved($vendor));

        return $vendor;
    }

    /**
     * رد فروشنده با دلیل
     */
    public function reject(Vendor $vendor, string $reason): Vendor
    {
        $vendor->update([
            'status'           => Vendor::STATUS_REJECTED,
            'rejection_reason' => $reason,
        ]);

        event(new VendorRejected($vendor, $reason));

        return $vendor;
    }

    /**
     * معلق کردن فروشنده
     */
    public function suspend(Vendor $vendor, string $reason = ''): Vendor
    {
        $vendor->update([
            'status'           => Vendor::STATUS_SUSPENDED,
            'rejection_reason' => $reason ?: null,
        ]);

        event(new VendorSuspended($vendor));

        return $vendor;
    }

    /**
     * بازفعال‌سازی فروشنده معلق
     */
    public function reactivate(Vendor $vendor): Vendor
    {
        $vendor->update([
            'status'           => Vendor::STATUS_ACTIVE,
            'rejection_reason' => null,
        ]);

        return $vendor;
    }

    /**
     * بروزرسانی تنظیمات فروشگاه توسط فروشنده
     *
     * @param array<string,mixed> $data
     */
    public function updateSettings(Vendor $vendor, array $data): Vendor
    {
        $fillable = [
            'shop_name', 'description', 'short_description',
            'phone', 'email', 'website', 'address',
            'payout_method', 'payout_details',
        ];

        $vendor->update(array_intersect_key($data, array_flip($fillable)));

        if (! empty($data['logo']) && $data['logo'] instanceof UploadedFile) {
            if ($vendor->logo) {
                Storage::disk('public')->delete($vendor->logo);
            }
            $vendor->update(['logo' => $data['logo']->store('vendors/logos', 'public')]);
        }

        if (! empty($data['banner']) && $data['banner'] instanceof UploadedFile) {
            if ($vendor->banner) {
                Storage::disk('public')->delete($vendor->banner);
            }
            $vendor->update(['banner' => $data['banner']->store('vendors/banners', 'public')]);
        }

        return $vendor->fresh();
    }

    /**
     * بروزرسانی تنظیمات key-value فروشنده
     *
     * @param array<string,mixed> $settings
     */
    public function updateVendorSettings(Vendor $vendor, array $settings): void
    {
        foreach ($settings as $key => $value) {
            $vendor->setSetting($key, $value);
        }
    }

    /**
     * آمار خلاصه فروشنده برای داشبورد
     *
     * @return array<string,mixed>
     */
    public function getDashboardStats(Vendor $vendor): array
    {
        $commissions = $vendor->commissions();

        return [
            'total_orders'   => $vendor->total_orders,
            'total_revenue'  => $vendor->total_sales,
            'pending_balance'=> (int) $commissions->where('status', 'cleared')->sum('net_amount'),
            'product_count'  => \Modules\Shop\Models\Product::where('seller_id', $vendor->user_id)->count(),
            'pending_orders' => DB::table('orders')
                ->where('vendor_id', $vendor->id)
                ->where('status', 'processing')
                ->count(),
            'recent_orders'  => DB::table('orders')
                ->where('vendor_id', $vendor->id)
                ->orderByDesc('created_at')
                ->limit(5)
                ->get(),
        ];
    }

    /**
     * آپلود مدارک فروشنده
     *
     * @param array<int,UploadedFile> $files
     */
    private function uploadDocuments(Vendor $vendor, array $files): void
    {
        $paths = [];
        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $paths[] = $file->store("vendors/{$vendor->id}/documents", 'public');
            }
        }

        if ($paths) {
            $vendor->update(['documents' => array_merge($vendor->documents ?? [], $paths)]);
        }
    }

    /** ساخت slug منحصربه‌فرد برای فروشگاه */
    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base;
        $i    = 1;

        while (Vendor::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        return $slug;
    }
}
