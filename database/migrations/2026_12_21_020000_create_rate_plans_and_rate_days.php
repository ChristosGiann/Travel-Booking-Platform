<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rate_plans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_type_id')->constrained()->restrictOnDelete();
            $table->index('room_type_id');
            $table->string('name');
            $table->boolean('refundable')->default(false);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });

        DB::statement("ALTER TABLE rate_plans
            ADD CONSTRAINT rate_plans_status_check CHECK (status IN ('draft', 'active', 'archived')),
            ADD CONSTRAINT rate_plans_name_check CHECK (name ~ '[^[:space:]]')");

        Schema::create('rate_days', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('rate_plan_id')->constrained()->restrictOnDelete();
            $table->date('stay_date');
            $table->bigInteger('price_amount_minor');
            $table->string('currency', 3);
            $table->smallInteger('minimum_stay')->default(1);
            $table->boolean('closed_to_arrival')->default(false);
            $table->boolean('closed_to_departure')->default(false);
            $table->timestamps();
            $table->unique(['rate_plan_id', 'stay_date']);
        });

        // SIX ISO 4217 List One (2026-09-17), entries with defined minor units.
        DB::statement("ALTER TABLE rate_days
            ADD CONSTRAINT rate_days_price_check CHECK (price_amount_minor >= 0),
            ADD CONSTRAINT rate_days_minimum_stay_check CHECK (minimum_stay >= 1),
            ADD CONSTRAINT rate_days_currency_check CHECK (currency IN (
                'AED', 'AFN', 'ALL', 'AMD', 'AOA', 'ARS', 'AUD', 'AWG', 'AZN', 'BAM',
                'BBD', 'BDT', 'BHD', 'BIF', 'BMD', 'BND', 'BOB', 'BOV', 'BRL', 'BSD',
                'BTN', 'BWP', 'BYN', 'BZD', 'CAD', 'CDF', 'CHE', 'CHF', 'CHW', 'CLF',
                'CLP', 'CNY', 'COP', 'COU', 'CRC', 'CUP', 'CVE', 'CZK', 'DJF', 'DKK',
                'DOP', 'DZD', 'EGP', 'ERN', 'ETB', 'EUR', 'FJD', 'FKP', 'GBP', 'GEL',
                'GHS', 'GIP', 'GMD', 'GNF', 'GTQ', 'GYD', 'HKD', 'HNL', 'HTG', 'HUF',
                'IDR', 'ILS', 'INR', 'IQD', 'IRR', 'ISK', 'JMD', 'JOD', 'JPY', 'KES',
                'KGS', 'KHR', 'KMF', 'KPW', 'KRW', 'KWD', 'KYD', 'KZT', 'LAK', 'LBP',
                'LKR', 'LRD', 'LSL', 'LYD', 'MAD', 'MDL', 'MGA', 'MKD', 'MMK', 'MNT',
                'MOP', 'MRU', 'MUR', 'MVR', 'MWK', 'MXN', 'MXV', 'MYR', 'MZN', 'NAD',
                'NGN', 'NIO', 'NOK', 'NPR', 'NZD', 'OMR', 'PAB', 'PEN', 'PGK', 'PHP',
                'PKR', 'PLN', 'PYG', 'QAR', 'RON', 'RSD', 'RUB', 'RWF', 'SAR', 'SBD',
                'SCR', 'SDG', 'SEK', 'SGD', 'SHP', 'SLE', 'SOS', 'SRD', 'SSP', 'STN',
                'SVC', 'SYP', 'SZL', 'THB', 'TJS', 'TMT', 'TND', 'TOP', 'TRY', 'TTD',
                'TWD', 'TZS', 'UAH', 'UGX', 'USD', 'USN', 'UYI', 'UYU', 'UYW', 'UZS',
                'VED', 'VES', 'VND', 'VUV', 'WST', 'XAD', 'XAF', 'XCD', 'XCG', 'XOF',
                'XPF', 'YER', 'ZAR', 'ZMW', 'ZWG'
            ))");
    }

    public function down(): void
    {
        Schema::dropIfExists('rate_days');
        Schema::dropIfExists('rate_plans');
    }
};
