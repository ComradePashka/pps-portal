<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['product_id', 'name', 'sku', 'price_cents', 'quantity'])]
class OrderItem extends Model
{
    public $timestamps = false;
}
