<?php

namespace App\Modules\GantiGo\Models;

use App\Models\User;
use App\Modules\AcademicCore\Models\AcademicClassGroup;
use App\Modules\AcademicCore\Models\AcademicSemester;
use App\Modules\AcademicCore\Models\AcademicSubject;
use App\Modules\AcademicCore\Models\AcademicSubjectOffering;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class ClassReplacement extends Model
{
    public const STATUS_PLANNED = 'planned';

    public const STATUS_PENDING_VERIFICATION = 'pending_verification';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_OVERDUE = 'overdue';

    public const STATUSES = [
        self::STATUS_PLANNED,
        self::STATUS_PENDING_VERIFICATION,
        self::STATUS_VERIFIED,
        self::STATUS_REJECTED,
        self::STATUS_CANCELLED,
        self::STATUS_OVERDUE,
    ];

    public const REPLACEMENT_METHODS = [
        'Face-to-face',
        'Online',
        'Hybrid',
        'Combined Class',
        'Others',
    ];

    public const REASON_CUTI_REHAT = 'cuti_rehat';

    public const REASON_URUSAN_RASMI = 'urusan_rasmi';

    public const REASON_KURSUS = 'kursus';

    public const REASON_EL_MC = 'el_mc';

    public const REASON_PROGRAM_JABATAN = 'program_jabatan';

    public const REASON_LAIN_LAIN = 'lain_lain';

    public const REPLACEMENT_REASONS = [
        self::REASON_CUTI_REHAT => 'CUTI REHAT',
        self::REASON_URUSAN_RASMI => 'URUSAN RASMI',
        self::REASON_KURSUS => 'KURSUS',
        self::REASON_EL_MC => 'EL/MC',
        self::REASON_PROGRAM_JABATAN => 'PROGRAM JABATAN',
        self::REASON_LAIN_LAIN => 'LAIN-LAIN',
    ];

    /**
     * Selectable replacement reasons, grouped by category. Labels are official department
     * terms (Bahasa Melayu). Keys are stored in `reason`; the category is derived from them.
     * `cuti_rehat` and `lain_lain` deliberately reuse legacy keys with the same meaning.
     *
     * @var array<string, array{label: string, description: string, reasons: array<string, string>}>
     */
    public const REASON_CATEGORIES = [
        'rasmi' => [
            'label' => 'URUSAN RASMI',
            'description' => 'Tugasan rasmi berkaitan jabatan, institusi atau organisasi luar.',
            'reasons' => [
                'rasmi_mesyuarat' => 'Mesyuarat Rasmi',
                'rasmi_luar_kawasan' => 'Urusan Rasmi di Luar Kawasan',
                'rasmi_dalam_institusi' => 'Urusan Rasmi di Dalam Institusi',
                'rasmi_kursus' => 'Menghadiri Kursus / Latihan / Bengkel',
                'rasmi_seminar' => 'Menghadiri Seminar / Persidangan',
                'rasmi_pembentangan' => 'Pembentangan / Penilaian / Pertandingan',
                'rasmi_penceramah' => 'Penceramah / Fasilitator Jemputan',
                'rasmi_agensi_industri' => 'Tugas Rasmi di Agensi / Industri',
                'rasmi_peperiksaan' => 'Tugas Peperiksaan',
                'rasmi_audit' => 'Audit / Akreditasi / Pemantauan',
                'rasmi_mengiringi_pelajar' => 'Mengiringi Pelajar ke Program / Pertandingan',
                'rasmi_panel_juri' => 'Panel Penilai / Juri',
                'rasmi_program_rasmi' => 'Program Rasmi POLIMAS / JPPKK',
            ],
        ],
        'cuti' => [
            'label' => 'CUTI',
            'description' => 'Ketidakhadiran disebabkan cuti yang diluluskan atau direkodkan.',
            'reasons' => [
                self::REASON_CUTI_REHAT => 'Cuti Rehat',
                'cuti_sakit' => 'Cuti Sakit (MC)',
                'cuti_kelompok' => 'Cuti Kelompok',
                'cuti_kecemasan' => 'Cuti Kecemasan',
                'cuti_tanpa_rekod' => 'Cuti Tanpa Rekod',
                'cuti_lain_diluluskan' => 'Cuti Lain yang Diluluskan',
            ],
        ],
        'lain' => [
            'label' => 'URUSAN LAIN',
            'description' => 'Keadaan khas yang menyebabkan pensyarah tidak dapat menjalankan kelas.',
            'reasons' => [
                'lain_keluarga' => 'Urusan Keluarga',
                'lain_peribadi' => 'Urusan Peribadi',
                'lain_kecemasan' => 'Kecemasan / Kemalangan',
                self::REASON_LAIN_LAIN => 'Lain-lain Alasan',
            ],
        ],
    ];

    /**
     * Legacy reason keys that are display-only, mapped to their category.
     *
     * @var array<string, string>
     */
    public const LEGACY_REASON_CATEGORIES = [
        self::REASON_URUSAN_RASMI => 'rasmi',
        self::REASON_KURSUS => 'rasmi',
        self::REASON_PROGRAM_JABATAN => 'rasmi',
        self::REASON_EL_MC => 'cuti',
    ];

    protected $fillable = [
        'semester_id',
        'academic_semester_id',
        'user_id',
        'course_id',
        'academic_subject_offering_id',
        'academic_subject_id',
        'programme_id',
        'already_implemented',
        'original_class_date',
        'original_start_time',
        'original_end_time',
        'original_venue',
        'original_duration_minutes',
        'replacement_date',
        'replacement_start_time',
        'replacement_end_time',
        'replacement_duration_minutes',
        'replacement_method',
        'replacement_venue',
        'reason',
        'remarks',
        'status',
        'implementation_submitted_at',
        'implementation_approved_by',
        'implementation_approved_at',
        'implementation_rejected_by',
        'implementation_rejected_at',
        'implementation_admin_remarks',
        'evidence_path',
        'evidence_original_name',
        'evidence_uploaded_at',
    ];

    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    public function lecturer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function academicSemester(): BelongsTo
    {
        return $this->belongsTo(AcademicSemester::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function academicSubjectOffering(): BelongsTo
    {
        return $this->belongsTo(AcademicSubjectOffering::class);
    }

    public function academicSubject(): BelongsTo
    {
        return $this->belongsTo(AcademicSubject::class);
    }

    public function programme(): BelongsTo
    {
        return $this->belongsTo(Programme::class);
    }

    public function classes(): BelongsToMany
    {
        return $this->belongsToMany(
            ClassGroup::class,
            'class_replacement_classes',
            'class_replacement_id',
            'class_id'
        )->withTimestamps();
    }

    public function academicClassGroups(): BelongsToMany
    {
        return $this->belongsToMany(
            AcademicClassGroup::class,
            'ganti_go_replacement_class_groups',
            'class_replacement_id',
            'academic_class_group_id'
        )->withTimestamps();
    }

    public function implementationApprovedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'implementation_approved_by');
    }

    public function implementationRejectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'implementation_rejected_by');
    }

    public function scopeForUser(Builder $query, User $user): Builder
    {
        return $query->where('user_id', $user->id);
    }

    public function scopeForSemesterContext(Builder $query, ?Semester $semester): Builder
    {
        if (! $semester) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($semester): void {
            if ($semester->academic_semester_id) {
                $query->where('academic_semester_id', $semester->academic_semester_id)
                    ->orWhere(function (Builder $query) use ($semester): void {
                        $query
                            ->whereNull('academic_semester_id')
                            ->where('semester_id', $semester->id);
                    });

                return;
            }

            $query->where('semester_id', $semester->id);
        });
    }

    public function scopeSubmittedForReview(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING_VERIFICATION);
    }

    public function scopePendingVerification(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_PENDING_VERIFICATION);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query
            ->where('status', self::STATUS_PLANNED)
            ->whereDate('replacement_date', '>=', now()->toDateString());
    }

    public function canBeEditedByLecturer(): bool
    {
        return ! $this->isArchived()
            && in_array($this->status, [self::STATUS_PLANNED, self::STATUS_REJECTED], true);
    }

    public function canBeCancelled(): bool
    {
        return ! $this->isArchived()
            && in_array($this->status, [self::STATUS_PLANNED, self::STATUS_REJECTED], true);
    }

    public function canSubmitImplementation(): bool
    {
        return ! $this->isArchived()
            && in_array($this->status, [self::STATUS_PLANNED, self::STATUS_REJECTED, self::STATUS_OVERDUE], true);
    }

    public function canBeReviewed(): bool
    {
        return $this->status === self::STATUS_PENDING_VERIFICATION;
    }

    public function isOwnedBy(User $user): bool
    {
        return (int) $this->user_id === (int) $user->id;
    }

    public function canBeReviewedBy(User $user): bool
    {
        return $this->canBeReviewed() && ! $this->isOwnedBy($user);
    }

    public function blocksSelfVerificationFor(User $user): bool
    {
        return $this->canBeReviewed() && $this->isOwnedBy($user);
    }

    public function isArchived(): bool
    {
        return $this->academicSemester?->isArchived()
            ?? $this->semester?->isArchived()
            ?? false;
    }

    public function statusLabel(): string
    {
        return self::labelForStatus($this->status);
    }

    public static function labelForStatus(string $status): string
    {
        return match ($status) {
            self::STATUS_PLANNED => 'Planned',
            self::STATUS_PENDING_VERIFICATION => 'Pending Verification',
            self::STATUS_VERIFIED => 'Verified',
            self::STATUS_REJECTED => 'Rejected',
            self::STATUS_CANCELLED => 'Cancelled',
            self::STATUS_OVERDUE => 'Not Submitted',
            default => 'Unknown',
        };
    }

    /**
     * @return array<string, string>
     */
    public static function replacementReasonOptions(): array
    {
        return self::REPLACEMENT_REASONS;
    }

    /**
     * @return array<string, array{label: string, description: string, reasons: array<string, string>}>
     */
    public static function reasonCategoryOptions(): array
    {
        return self::REASON_CATEGORIES;
    }

    /**
     * @return list<string>
     */
    public static function selectableReasonKeys(): array
    {
        return array_merge(...array_values(array_map(
            fn (array $category): array => array_keys($category['reasons']),
            self::REASON_CATEGORIES
        )));
    }

    public static function reasonCategoryFor(?string $reason): ?string
    {
        if (! $reason) {
            return null;
        }

        $normalized = self::normalizeReasonValue($reason);

        foreach (self::REASON_CATEGORIES as $key => $category) {
            if (array_key_exists($normalized, $category['reasons'])) {
                return $key;
            }
        }

        return self::LEGACY_REASON_CATEGORIES[$normalized] ?? null;
    }

    public static function reasonBelongsToCategory(?string $reason, ?string $category): bool
    {
        return $reason !== null
            && $category !== null
            && array_key_exists($reason, self::REASON_CATEGORIES[$category]['reasons'] ?? []);
    }

    public static function reasonLabelFor(?string $reason): string
    {
        if (! $reason) {
            return 'No reason provided.';
        }

        $normalized = self::normalizeReasonValue($reason);
        $categoryKey = self::reasonCategoryFor($normalized);

        if ($categoryKey === null) {
            return self::REPLACEMENT_REASONS[$normalized] ?? strtoupper($reason);
        }

        $categoryLabel = self::REASON_CATEGORIES[$categoryKey]['label'];
        $reasonLabel = self::REASON_CATEGORIES[$categoryKey]['reasons'][$normalized]
            ?? self::REPLACEMENT_REASONS[$normalized]
            ?? strtoupper($reason);

        return strcasecmp($categoryLabel, $reasonLabel) === 0
            ? $categoryLabel
            : "{$categoryLabel} — {$reasonLabel}";
    }

    public static function normalizeReasonValue(mixed $reason): mixed
    {
        if (! is_string($reason) || $reason === '') {
            return $reason;
        }

        return trim((string) preg_replace('/[^a-z0-9]+/', '_', strtolower($reason)), '_');
    }

    public function reasonLabel(): string
    {
        return self::reasonLabelFor($this->reason);
    }

    public function formattedClassGroups(): string
    {
        $academicClassNames = $this->academicClassGroups->pluck('class_name')->filter()->values();

        if ($academicClassNames->isNotEmpty()) {
            return $academicClassNames->join(', ');
        }

        $classNames = $this->classes->pluck('class_name')->filter()->values();

        return $classNames->isNotEmpty()
            ? $classNames->join(', ')
            : ($this->course?->class_name ?: 'Not assigned');
    }

    public function displayCourseCode(): string
    {
        return $this->academicSubject?->course_code
            ?? $this->academicSubjectOffering?->subject?->course_code
            ?? $this->course?->course_code
            ?? 'Legacy Course';
    }

    public function displayCourseName(): string
    {
        return $this->academicSubject?->course_name
            ?? $this->academicSubjectOffering?->subject?->course_name
            ?? $this->course?->course_name
            ?? '';
    }

    public function displayCourseLabel(): string
    {
        $name = $this->displayCourseName();

        return trim($this->displayCourseCode().($name !== '' ? " - {$name}" : ''));
    }

    public function displaySemesterName(): string
    {
        return $this->academicSemester?->name
            ?? $this->semester?->name
            ?? 'Legacy Semester';
    }

    public function displaySemesterSession(): string
    {
        return $this->academicSemester?->academic_session
            ?? $this->semester?->session_code
            ?? 'Legacy Session';
    }

    public function formattedDuration(?int $minutes): string
    {
        if (! $minutes) {
            return 'Not calculated';
        }

        $hours = intdiv($minutes, 60);
        $remaining = $minutes % 60;

        return trim(($hours ? "{$hours}h " : '').($remaining ? "{$remaining}m" : ''));
    }

    protected function casts(): array
    {
        return [
            'already_implemented' => 'boolean',
            'original_class_date' => 'date',
            'replacement_date' => 'date',
            'implementation_submitted_at' => 'datetime',
            'implementation_approved_at' => 'datetime',
            'implementation_rejected_at' => 'datetime',
            'evidence_uploaded_at' => 'datetime',
        ];
    }
}
