<?php

namespace App\Services;

use App\Models\User;
use App\Modules\PhotoRepository\Models\MediaPhoto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class StaffPortraits
{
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

        return $staff->mapWithKeys(function (User $person) use ($officialPhotos): array {
            $official = $officialPhotos->get($person->id);
            $urls = [$official?->thumbnailUrl(), $official?->photoUrl()];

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
