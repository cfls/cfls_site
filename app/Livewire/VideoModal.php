<?php

namespace App\Livewire;

use App\Models\Synonym;
use App\Models\VideoTheme;
use Livewire\Component;

class VideoModal extends Component
{
    public bool $open = false;
    public array $videos = [];
    public string $displayTitle = '';
    public array $synonyms = [];

    protected $listeners = ['openVideoModal' => 'openByTitle'];

    public function openByTitle(string $title): void
    {
        // Same grouping as Dictionary::query(), so the carousel shows every
        // variant the list counted (e.g. the 4 "Été (… main…) (n)" signs).
        $items = VideoTheme::query()
            ->where('active', true)
            ->whereRaw(VideoTheme::displayTitleSql() . ' = ?', [$title])
            ->orderBy('sort_key')
            ->get();

        if ($items->isEmpty()) {
            $this->dispatch('notify', type: 'error', message: 'Vidéo introuvable');
            return;
        }

        $this->videos = $items->map(function ($data) {
            $videoId = pathinfo($data->url ?? $data->code_video ?? '', PATHINFO_FILENAME);
            return [
                'id'     => $data->id,
                'title'  => $data->title,
                'url'    => "https://res.cloudinary.com/dmhdsjmzf/video/upload/q_auto,w_1280,f_auto,c_limit/{$videoId}.mp4",
                'poster' => "https://res.cloudinary.com/dmhdsjmzf/video/upload/so_0,w_400,q_auto:low/{$videoId}.jpg",
            ];
        })->values()->toArray();

        $ids = $items->pluck('id')->toArray();
        $this->synonyms = Synonym::whereIn('video_theme_cloudinary_id', $ids)
            ->pluck('word')
            ->unique()
            ->sortByFrench()
            ->values()
            ->toArray();

        $this->displayTitle = $title;
        $this->open = true;
    }

    public function close(): void
    {
        $this->open = false;
        $this->videos = [];
        $this->displayTitle = '';
        $this->synonyms = [];
    }

    public function render()
    {
        return view('livewire.video-modal');
    }
}
