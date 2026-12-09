<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountGroup extends Model
{
    protected $table = 'account_groups';

    protected $fillable = [
        'category_id',
        'code',
        'name',
    ];

    protected $casts = [
        'category_id' => 'integer',
    ];

    /**
     * The fixed group skeleton (code => [name, category code]). Groups cannot be
     * added from the UI, so these must exist for any account to be created.
     */
    public const DEFAULTS = [
        '1100' => ['Current Assets', '1000'],
        '1200' => ['Non Current Assets', '1000'],
        '2100' => ['Current Liabilities', '2000'],
        '2200' => ['Long Term Liabilities', '2000'],
        '3100' => ['Owner Equity', '3000'],
        '4100' => ['Operating Income', '4000'],
        '5100' => ['Administrative Expenses', '5000'],
        '5200' => ['Selling Expenses', '5000'],
    ];

    /**
     * Create any missing default group. Hosts without shell/DB access (the live
     * cPanel site is deployed over FTP, so seeders never run there) would
     * otherwise have no groups and nobody could add an account. Idempotent and
     * cheap: a single count query once all defaults exist.
     */
    public static function ensureDefaults(): void
    {
        if (static::whereIn('code', array_keys(self::DEFAULTS))->count() === count(self::DEFAULTS)) {
            return;
        }

        $categoryIdByCode = AccountCategory::pluck('id', 'code');
        foreach (self::DEFAULTS as $code => [$name, $categoryCode]) {
            if (! isset($categoryIdByCode[$categoryCode])) {
                continue; // category missing — skip rather than create an orphan
            }
            static::firstOrCreate(
                ['code' => (string) $code],
                ['name' => $name, 'category_id' => $categoryIdByCode[$categoryCode]],
            );
        }
    }

    /** Parent category. */
    public function category()
    {
        return $this->belongsTo(AccountCategory::class, 'category_id');
    }

    /** Ledger accounts under this group. */
    public function accounts()
    {
        return $this->hasMany(Account::class, 'group_id');
    }
}
