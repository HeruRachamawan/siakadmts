<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('exam_questions', 'image_position')) {
            Schema::table('exam_questions', function (Blueprint $table) {
                $table->string('image_position', 20)->nullable()->default('below')->after('question_image');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('exam_questions', 'image_position')) {
            Schema::table('exam_questions', function (Blueprint $table) {
                $table->dropColumn('image_position');
            });
        }
    }
};
