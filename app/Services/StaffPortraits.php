<?php

namespace App\Services;

use App\Models\User;
use App\Modules\PhotoRepository\Models\MediaPhoto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class StaffPortraits
{
    /**
     * Background-free copies of portraits, made by scripts/organization-chart-cutouts.py. Each is named after the photo
     * it came from, so replacing a photo falls back to the new original instead of showing an outdated cutout.
     */
    private const CUTOUT_DIRECTORY = 'organization-chart';

    /**
     * @param  Collection<int, User>  $staff
     * @return Collection<int, string>
     */
    public function officialUrls(Collection $staff): Collection
    {
        return $this->officialPhotos($staff)
            ->map(fn (MediaPhoto $photo) => $photo->thumbnailUrl())
            ->filter();
    }

    /**
     * @param  Collection<int, User>  $staff
     * @return Collection<int, list<string>>
     */
    public function chartUrls(Collection $staff): Collection
    {
        $officialPhotos = $this->officialPhotos($staff);
        $cutouts = array_flip(Storage::disk('public')->files(self::CUTOUT_DIRECTORY));

        return $staff->mapWithKeys(function (User $person) use ($officialPhotos, $cutouts): array {
            $official = $officialPhotos->get($person->id);
            $cutout = self::CUTOUT_DIRECTORY.'/'.pathinfo((string) ($official?->photo_path ?: $person->profile_photo), PATHINFO_FILENAME).'.webp';
            $urls = [
                isset($cutouts[$cutout]) ? Storage::url($cutout) : null,
                $official?->thumbnailUrl(),
                $official?->photoUrl(),
            ];

            if ($person->profile_photo) {
                $urls[] = Storage::url($person->profile_photo);
            }

            return [$person->id => array_values(array_unique(array_filter($urls)))];
        });
    }

    /**
     * @param  Collection<int, User>  $staff
     * @return Collection<int, MediaPhoto>
     */
    private function officialPhotos(Collection $staff): Collection
    {
        $staff = $staff->filter();

        if ($staff->isEmpty()) {
            return collect();
        }

        return MediaPhoto::query()
            ->approved()
            ->where('is_current_official', true)
            ->whereHas('profile', fn ($query) => $query->whereIn('linked_user_id', $staff->pluck('id')))
            ->with('profile:id,linked_user_id')
            ->latest('approved_at')
            ->get()
            ->unique(fn (MediaPhoto $photo) => $photo->profile?->linked_user_id)
            ->keyBy(fn (MediaPhoto $photo) => $photo->profile?->linked_user_id);
    }
}
