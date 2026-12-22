<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Post extends Model { protected $fillable=['title','body','type','media_path','published_at']; protected $casts=['published_at'=>'datetime']; }
