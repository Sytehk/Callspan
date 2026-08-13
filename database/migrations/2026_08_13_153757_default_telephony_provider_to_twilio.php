<?php

declare(strict_types=1);

use App\Enums\TelephonyProvider;
use App\Exceptions\Telephony\AlreadyLockedException;
use App\Services\Telephony\TelephonyLock;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Sets Twilio as the default telephony provider when the platform
     * already has data. The app locks to one provider permanently (see
     * TelephonyProviderConfig, TelephonyLock), and before provider choice
     * existed Twilio was the only provider, so a database that is already
     * in use is set to Twilio here, silently: no prompt, no banner, no
     * behaviour change. The only difference is a row in telephony_providers.
     *
     * "Already in use" means an admin account exists. A fresh database has
     * no users at all at the point migrations run (the admin account is
     * created by the seeder afterwards), so that case is left a deliberate
     * no-op and the provider is chosen on the admin Telephony page instead.
     * Getting this backwards would lock a fresh database to Twilio before
     * the admin ever saw the choice.
     *
     * Written through TelephonyLock — never a builder upsert() or mass
     * update — because a mass update fires no model events and would
     * silently skip TelephonyProviderConfig's single-lock guard. Resolving
     * it here is not awkward: migrations run inside a fully booted
     * application (this class itself is bound as a singleton with no
     * constructor arguments), so `app(TelephonyLock::class)` is exactly as
     * safe as anywhere else in the codebase.
     *
     * Idempotent by construction: locking the same provider twice is a
     * documented no-op in TelephonyLock::lock(), and if some other
     * provider is already set (e.g. Plivo was chosen before an admin
     * account, and therefore this migration's condition, existed)
     * that is a real, deliberate choice that must be left exactly as it
     * is, not overridden just because an admin now also exists. lock()
     * reports that case with AlreadyLockedException rather than silently
     * doing nothing, so it is caught here.
     */
    public function up(): void
    {
        $hasAdmin = DB::table('role_user')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.slug', 'admin')
            ->exists();

        if (! $hasAdmin) {
            return;
        }

        try {
            app(TelephonyLock::class)->lock(TelephonyProvider::TWILIO);
        } catch (AlreadyLockedException) {
            // Another provider already holds the lock — leave it alone.
        }
    }

    /**
     * Deliberately a no-op.
     *
     * The provider lock is a one-way product decision everywhere else in
     * this codebase: switching providers is a distinct, explicit admin
     * reset, never something a migration rollback should do as a side
     * effect. There is also no reliable way to tell "the lock this
     * migration created" apart from a same-shaped Twilio lock made
     * afterwards without an actor, so an
     * attempt to unlock only "what this migration did" would really just
     * be guessing. Releasing the lock unconditionally would be worse: it
     * could undo a legitimate change made by something else entirely
     * after up() ran. Rolling back this migration therefore leaves
     * whatever is currently locked untouched; reversing the lock itself,
     * if that is ever genuinely wanted, is what the admin reset flow
     * (TelephonyLock::release()) is for.
     */
    public function down(): void
    {
        // Intentionally empty — see the docblock above.
    }
};
