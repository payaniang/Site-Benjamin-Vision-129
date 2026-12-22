<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up():void {
  Schema::create('posts',function(Blueprint $t){$t->id();$t->string('title');$t->text('body')->nullable();$t->string('type')->default('article');$t->string('media_path')->nullable();$t->timestamp('published_at')->nullable();$t->timestamps();});
  Schema::create('events',function(Blueprint $t){$t->id();$t->string('title');$t->text('description')->nullable();$t->string('location')->nullable();$t->dateTime('starts_at');$t->dateTime('ends_at')->nullable();$t->string('poster_path')->nullable();$t->timestamps();});
  Schema::create('event_phases',function(Blueprint $t){$t->id();$t->foreignId('event_id')->constrained()->cascadeOnDelete();$t->string('phase');$t->text('notes')->nullable();$t->string('document_path')->nullable();$t->timestamps();$t->unique(['event_id','phase']);});
  Schema::create('commissions',function(Blueprint $t){$t->id();$t->string('name');$t->text('description')->nullable();$t->string('responsible')->nullable();$t->timestamps();});
  Schema::create('members',function(Blueprint $t){$t->id();$t->string('first_name');$t->string('last_name');$t->unsignedTinyInteger('age')->nullable();$t->string('phone');$t->string('city')->nullable();$t->foreignId('commission_id')->nullable()->constrained()->nullOnDelete();$t->timestamps();});
  Schema::create('membership_applications',function(Blueprint $t){$t->id();$t->string('first_name');$t->string('last_name');$t->unsignedTinyInteger('age');$t->string('phone');$t->string('city');$t->string('status')->default('nouvelle');$t->timestamps();});
 }
 public function down():void {foreach(['membership_applications','members','commissions','event_phases','events','posts'] as $table)Schema::dropIfExists($table);}
};
