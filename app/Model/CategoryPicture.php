<?php

namespace App\Model;

use Illuminate\Database\Eloquent\Model;

class CategoryPicture extends Model
{
    protected $fillable = ['title', 'url', 'url_mobile', 'keyword', 'link', 'position', 'category_id'];

    public function desktopUrl()
    {
        $u = trim((string) $this->url);
        if ($u === '') {
            return '';
        }
        return (strpos($u, 'http') === 0 || strpos($u, '/') === 0) ? $u : ('/upload/' . ltrim($u, '/'));
    }

    public function mobileUrl()
    {
        $u = trim((string) ($this->url_mobile ?? ''));
        if ($u === '') {
            return null;
        }
        return (strpos($u, 'http') === 0 || strpos($u, '/') === 0) ? $u : ('/upload/' . ltrim($u, '/'));
    }

    public function category(){
        return $this->belongsTo('App\Model\Category');
    }
}
