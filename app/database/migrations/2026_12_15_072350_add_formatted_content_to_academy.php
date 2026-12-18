<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use VmEngine\Synapse\Models\Config;

return new class extends Migration
{
    private const COLUMNS = [
        'academy_course_versions' => 'overview_html',
        'academy_learning_path_versions' => 'overview_html',
        'academy_lessons' => 'body_html',
        'academy_resources' => 'content_html',
        'academy_practical_assignments' => 'instructions_html',
    ];

    public function up(): void
    {
        foreach (self::COLUMNS as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column): void {
                $table->longText($column)->nullable();
            });
        }

        Config::firstOrCreate(
            ['group' => 'cms', 'key' => 'editor.driver'],
            ['value' => 'tinymce', 'label' => 'Finance School default editor'],
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::COLUMNS as $name => $column) {
            Schema::table($name, function (Blueprint $table) use ($column): void {
                $table->dropColumn($column);
            });
        }

        Config::query()->where('group', 'cms')->where('key', 'editor.driver')
            ->where('value', 'tinymce')->where('label', 'Finance School default editor')->delete();
    }
};
