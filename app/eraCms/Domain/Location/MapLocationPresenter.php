<?php

namespace App\eraCms\Domain\Location;

trait MapLocationPresenter
{
    /**
     * @return string
     */
    public function getMapInfo()
    {
        return "<div class='mapPop'><h5>".stripslashes($this->title).'</h5>'.$this->getDisplayBlockAttribute().'<br></div>';
    }

    /**
     * @return string
     */
    public function getMapMarker()
    {
        return asset('website/images/map_marker.png');
    }
}
