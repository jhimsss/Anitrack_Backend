<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('user_profiles');

        Schema::create('user_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->string('phone')->nullable();
            $table->string('barangay')->nullable();
            $table->string('municipality')->nullable();
            $table->string('province')->nullable();
            $table->date('birthdate')->nullable();
            $table->integer('years_farming')->default(0);
            $table->timestamps();

            $table->index('user_id');
        });

        DB::statement('
            INSERT INTO user_profiles (
                user_id, phone, barangay, municipality, province, 
                birthdate, years_farming, 
                created_at, updated_at
            )
            SELECT 
                id, phone, barangay, municipality, province,
                birthdate, years_farming,
                created_at, updated_at
            FROM users
        ');

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'barangay', 'municipality', 'province', 
                'birthdate', 'years_farming'
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone')->nullable()->after('email');
            $table->string('barangay')->nullable()->after('phone');
            $table->string('municipality')->nullable()->after('barangay');
            $table->string('province')->nullable()->after('municipality');
            $table->date('birthdate')->nullable()->after('province');
            $table->integer('years_farming')->default(0)->after('birthdate');
        });

        DB::statement('
            UPDATE users u
            JOIN user_profiles up ON u.id = up.user_id
            SET 
                u.phone = up.phone,
                u.barangay = up.barangay,
                u.municipality = up.municipality,
                u.province = up.province,
                u.birthdate = up.birthdate,
                u.years_farming = up.years_farming
        ');

        Schema::dropIfExists('user_profiles');
    }
};
