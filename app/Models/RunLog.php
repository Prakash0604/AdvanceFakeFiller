<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class RunLog extends Model {
    public $timestamps = false;
    protected $fillable = ['schema_id','table_name','records_inserted','status','error_message','error_count','duration_ms'];
    protected $casts    = ['created_at'=>'datetime'];
    const CREATED_AT    = 'created_at';
    const UPDATED_AT    = null;
    public function schema() { return $this->belongsTo(Schema::class); }
}
