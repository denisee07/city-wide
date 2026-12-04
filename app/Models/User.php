<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'barangay_id',
        'qr_code',
        'status',
        'phone',
        'purok',
        'address',
        'latitude',
        'longitude',
        'birth_date',
        'avatar',
        'bio',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'birth_date' => 'date',
            'latitude' => 'double',
            'longitude' => 'double',
        ];
    }

    /**
     * Every resident gets a QR identity the moment the row exists.
     *
     * The code used to be written after registration only, so seeded and
     * imported residents had a blank "My QR Code" page. Issuing it here means
     * any creation path — registration, seeder, factory, admin import — ends
     * up with a unique code, not just the one that remembered to ask.
     */
    protected static function booted(): void
    {
        static::saving(function (User $user) {
            if ($user->role === 'resident' && blank($user->qr_code)) {
                $user->qr_code = self::newQrCode();
            }
        });
    }

    /* ------------------------------------------------------------------ */
    /* Roles                                                               */
    /* ------------------------------------------------------------------ */

    /**
     * The only two roles the interface offers.
     *
     * resident   — signs in to the Resident portal
     * city_admin — signs in to the City Administrator console
     */
    public const ROLES = [
        'resident' => 'Resident',
        'city_admin' => 'City Administrator',
    ];

    /**
     * Every stored value that opens the City Administrator console.
     *
     * 'admin' and 'staff' are the retired barangay-level roles. Rows that
     * still carry them keep working — they simply fold into the one
     * administrator interface — so a check asks "is this an officer" instead
     * of comparing one string. Do not assign either to a new account; use
     * 'city_admin'.
     */
    public const OFFICIAL_ROLES = ['city_admin', 'admin', 'staff'];

    /** May open the /admin console. */
    public function isOfficial(): bool
    {
        return in_array($this->role, self::OFFICIAL_ROLES, true);
    }

    /**
     * The role as it should read anywhere on screen, so the retired "Barangay
     * Staff" and "Barangay Admin" names never resurface in a table or badge.
     */
    public function getRoleLabelAttribute(): string
    {
        return $this->isOfficial()
            ? self::ROLES['city_admin']
            : (self::ROLES[$this->role] ?? ucfirst($this->role));
    }

    /* ------------------------------------------------------------------ */
    /* Barangay                                                            */
    /* ------------------------------------------------------------------ */

    /**
     * For a resident this is where they live, and it decides which
     * announcements, job posts and queue board reach them. For an officer it
     * is their home barangay: the console opens filtered to it, but that is a
     * default they can change, not a ceiling. See App\Support\BarangayFilter.
     */
    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    /** The barangay an officer's console opens on, null for the whole city. */
    public function homeBarangayId(): ?int
    {
        return $this->isOfficial() ? $this->barangay_id : null;
    }

    /* ------------------------------------------------------------------ */
    /* Resident QR identity                                                */
    /* ------------------------------------------------------------------ */

    /**
     * A code no other row holds.
     *
     * 80 random bits as upper-case hex, prefixed so a scan is recognisable as
     * a resident identity. The unique index on users.qr_code is the real
     * guarantee; the lookup only avoids handing the database a collision.
     */
    public static function newQrCode(): string
    {
        do {
            $code = 'RES-'.strtoupper(bin2hex(random_bytes(10)));
        } while (static::query()->where('qr_code', $code)->exists());

        return $code;
    }

    /**
     * Issue and persist a code for an account that has none.
     *
     * Rows that predate automatic issuance (seed data, imports) heal the
     * first time they are looked at, so a blank card cannot linger.
     */
    public function ensureQrCode(): string
    {
        if (blank($this->qr_code)) {
            $this->qr_code = static::newQrCode();
            $this->saveQuietly();
        }

        return $this->qr_code;
    }

    /* ------------------------------------------------------------------ */
    /* Relations                                                           */
    /* ------------------------------------------------------------------ */

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function documentRequests(): HasMany
    {
        return $this->hasMany(DocumentRequest::class);
    }

    public function appointments(): HasMany
    {
        return $this->hasMany(Appointment::class);
    }

    public function queueTickets(): HasMany
    {
        return $this->hasMany(QueueTicket::class);
    }

    public function freedomPosts(): HasMany
    {
        return $this->hasMany(FreedomPost::class);
    }

    public function getInitialsAttribute(): string
    {
        $parts = preg_split('/\s+/', trim($this->name));

        return strtoupper(substr($parts[0] ?? 'U', 0, 1).substr($parts[1] ?? '', 0, 1));
    }
}
