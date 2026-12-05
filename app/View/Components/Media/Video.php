<?php

namespace App\View\Components\Media;

use Illuminate\Contracts\View\View;

class Video extends EmbedComponent
{
    public string $video;

    public string $ratio;

    public string $extra_class;

    public $url;

    /**
     * Video constructor.
     */
    public function __construct(string $video, string $ratio = '16x9', string $classExtra = '')
    {
        $this->video = $video;
        $this->ratio = $ratio;
        $this->extra_class = $classExtra;
        $this->url = $this->getUrl();
    }

    /**
     * Get the view / contents that represent the component.
     *
     * @return View|string
     */
    public function render()
    {
        return view('components.media.video');
    }

    public function getUrl(): string
    {
        return 'https://www.youtube-nocookie.com/embed/'.$this->video.'?rel=0';
    }
}
