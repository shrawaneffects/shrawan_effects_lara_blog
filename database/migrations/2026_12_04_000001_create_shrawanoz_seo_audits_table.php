<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('shrawanoz_audit_runs')) {
            Schema::create('shrawanoz_audit_runs', function (Blueprint $table) {
                $table->id();
                $table->string('target_url', 500);
                $table->string('domain', 255)->index();
                $table->string('status', 30)->default('crawling')->index();
                $table->integer('max_pages')->default(250);
                $table->integer('health_score')->default(100);
                $table->integer('total_discovered')->default(0);
                $table->integer('total_crawled')->default(0);
                $table->integer('total_errors')->default(0);
                $table->integer('total_warnings')->default(0);
                $table->integer('total_notices')->default(0);
                $table->integer('total_issues')->default(0);
                $table->integer('avg_load_time_ms')->default(0);
                $table->json('issue_summary')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('shrawanoz_audit_pages')) {
            Schema::create('shrawanoz_audit_pages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('run_id')->constrained('shrawanoz_audit_runs')->cascadeOnDelete();
                $table->string('url', 700);
                $table->char('url_hash', 40);
                $table->string('found_on_url', 700)->nullable();
                $table->boolean('is_crawled')->default(false)->index();
                $table->smallInteger('status_code')->nullable()->index();
                $table->string('final_url', 700)->nullable();
                $table->tinyInteger('redirect_hops')->default(0);
                $table->json('redirect_chain')->nullable();
                $table->integer('load_time_ms')->nullable();
                $table->string('title', 500)->nullable();
                $table->tinyInteger('title_count')->default(0);
                $table->smallInteger('title_length')->default(0);
                $table->text('meta_description')->nullable();
                $table->smallInteger('description_length')->default(0);
                $table->string('h1_text', 500)->nullable();
                $table->tinyInteger('h1_count')->default(0);
                $table->string('canonical_url', 700)->nullable();
                $table->string('meta_robots', 255)->nullable();
                $table->string('x_robots_tag', 255)->nullable();
                $table->boolean('has_meta_refresh')->default(false);
                $table->integer('word_count')->default(0);
                $table->char('content_hash', 40)->nullable()->index();
                $table->integer('internal_links_count')->default(0);
                $table->integer('external_links_count')->default(0);
                $table->integer('issues_count')->default(0);
                $table->string('error_message', 500)->nullable();
                $table->timestamp('crawled_at')->nullable();
                $table->timestamps();

                $table->unique(['run_id', 'url_hash']);
            });
        }

        if (!Schema::hasTable('shrawanoz_audit_issues')) {
            Schema::create('shrawanoz_audit_issues', function (Blueprint $table) {
                $table->id();
                $table->foreignId('run_id')->constrained('shrawanoz_audit_runs')->cascadeOnDelete();
                $table->foreignId('page_id')->constrained('shrawanoz_audit_pages')->cascadeOnDelete();
                $table->string('issue_key', 64)->index();
                $table->string('issue_label', 100);
                $table->string('severity', 20)->index();
                $table->string('category', 50)->index();
                $table->string('page_url', 700);
                $table->string('found_on_url', 700)->nullable();
                $table->smallInteger('status_code')->nullable();
                $table->text('details')->nullable();
                $table->text('recommendation')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('shrawanoz_audit_issues');
        Schema::dropIfExists('shrawanoz_audit_pages');
        Schema::dropIfExists('shrawanoz_audit_runs');
    }
};
