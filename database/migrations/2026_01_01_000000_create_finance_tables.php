<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('is_demo')->default(false));

        Schema::create('accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->bigInteger('opening_balance_cents')->default(0);
            $table->timestamps();
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('kind', 7);
            $table->unique(['user_id', 'name', 'kind']);
        });

        Schema::create('recurrences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 7);
            $table->unsignedBigInteger('amount_cents');
            $table->string('description', 120);
            $table->unsignedTinyInteger('day_of_month');
            $table->date('starts_on');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('recurrence_id')->nullable()->constrained()->nullOnDelete();
            $table->string('kind', 7);
            $table->unsignedBigInteger('amount_cents');
            $table->string('description', 120);
            $table->date('due_date');
            $table->date('paid_at')->nullable();
            $table->uuid('group_id')->nullable()->index();
            $table->unsignedSmallInteger('installment')->default(1);
            $table->unsignedSmallInteger('installments')->default(1);
            $table->boolean('is_transfer')->default(false);
            $table->string('import_hash', 40)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'due_date']);
            // Idempotência garantida pelo banco, não só pelo código.
            $table->unique(['recurrence_id', 'due_date']);
            $table->unique(['account_id', 'import_hash']);
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained()->cascadeOnDelete();
            $table->date('month');
            $table->unsignedBigInteger('limit_cents');
            $table->unique(['category_id', 'month']);
        });
    }

    public function down(): void
    {
        foreach (['budgets', 'transactions', 'recurrences', 'categories', 'accounts'] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_demo'));
    }
};
