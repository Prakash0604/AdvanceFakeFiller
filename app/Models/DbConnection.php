<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class DbConnection extends Model {
    protected $fillable = ['name','driver','host','port','database','username','password','last_status','last_error','tested_at'];
    protected $hidden   = ['password'];
    protected $casts    = ['tested_at'=>'datetime'];
    public function schemas() {
        return $this->hasMany(Schema::class,'connection_id');
    }
}
