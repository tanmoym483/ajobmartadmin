<?php

namespace App\Models;

use CodeIgniter\Model;

class PopupBannerModel extends Model
{
    protected $table         = 'popup_banners';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'title', 'image', 'link_url', 'sort_order',
        'is_active', 'start_date', 'end_date', 'frequency',
    ];

    /** The one popup to show today (lowest display order), or null. */
    public function getPopup(): ?array
    {
        $today = date('Y-m-d');

        return $this->where('is_active', 1)
            ->groupStart()
                ->where('start_date', null)
                ->orWhere('start_date <=', $today)
            ->groupEnd()
            ->groupStart()
                ->where('end_date', null)
                ->orWhere('end_date >=', $today)
            ->groupEnd()
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'DESC')
            ->first();
    }
}
