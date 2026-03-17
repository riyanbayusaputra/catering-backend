<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['order_id', 'menu_id', 'qty', 'price', 'subtotal'];

    protected $casts = ['price' => 'float', 'subtotal' => 'float'];

    public function menu()
    {
        return $this->belongsTo(Menu::class);
    }
}