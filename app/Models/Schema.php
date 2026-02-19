<?php
// ─── app/Models/Schema.php ────────────────────────
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Schema extends Model {
    protected $fillable = ['name','table_name','connection_id','default_count','ignore_errors','fields','last_run'];
    protected $casts    = ['fields'=>'array','ignore_errors'=>'boolean','last_run'=>'datetime'];
    public function connection() { return $this->belongsTo(DbConnection::class,'connection_id'); }
    public function logs()       { return $this->hasMany(RunLog::class); }
    public function getFieldsCountAttribute() { return count($this->fields ?? []); }
}
