<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use App\Models\ExchangeRateHistory;

class ExchangeRateService
{
    protected $apiKey;
    protected $baseUrl = 'https://api.exchangerate-api.com/v4/latest/';
    protected $fallbackUrl = 'https://api.frankfurter.app/latest';

    public function __construct()
    {
        $this->apiKey = config('services.exchange_rate.api_key');
    }

    /**
     * Get exchange rate for a currency pair
     */
    public function getExchangeRate($fromCurrency, $toCurrency = 'TZS')
    {
        $cacheKey = "exchange_rate_{$fromCurrency}_{$toCurrency}";
        
        // Try to get from cache first
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        // Try to get from database history
        $historyRate = ExchangeRateHistory::getLatestRate($fromCurrency, $toCurrency);
        if ($historyRate) {
            Cache::put($cacheKey, $historyRate->rate, now()->addHour());
            return $historyRate->rate;
        }

        try {
            $rate = $this->fetchFromAPI($fromCurrency, $toCurrency);
            
            if ($rate) {
                // Store in history
                ExchangeRateHistory::storeRate($fromCurrency, $toCurrency, $rate, now()->toDateString(), 'api');
                
                // Cache for 1 hour
                Cache::put($cacheKey, $rate, now()->addHour());
                return $rate;
            }
        } catch (\Exception $e) {
            Log::error('Exchange rate API error: ' . $e->getMessage());
        }

        // Return fallback rate and store it
        $fallbackRate = $this->getFallbackRate($fromCurrency, $toCurrency);
        ExchangeRateHistory::storeRate($fromCurrency, $toCurrency, $fallbackRate, now()->toDateString(), 'fallback');
        
        return $fallbackRate;
    }

    /**
     * Fetch exchange rate from API
     */
    protected function fetchFromAPI($fromCurrency, $toCurrency)
    {
        $url = $this->baseUrl . $fromCurrency;
        
        $response = Http::timeout(10)->get($url);
        
        if ($response->successful()) {
            $data = $response->json();
            
            if (isset($data['rates'][$toCurrency])) {
                return $data['rates'][$toCurrency];
            }
        }

        // Try fallback API
        return $this->fetchFromFallbackAPI($fromCurrency, $toCurrency);
    }

    /**
     * Fetch from fallback API
     */
    protected function fetchFromFallbackAPI($fromCurrency, $toCurrency)
    {
        $url = $this->fallbackUrl . "?from={$fromCurrency}&to={$toCurrency}";
        
        $response = Http::timeout(10)->get($url);
        
        if ($response->successful()) {
            $data = $response->json();
            
            if (isset($data['rates'][$toCurrency])) {
                return $data['rates'][$toCurrency];
            }
        }

        return null;
    }

    /**
     * Get fallback exchange rates (hardcoded for reliability)
     */
    protected function getFallbackRate($fromCurrency, $toCurrency)
    {
        $rates = [
            'USD' => 2500.00,  // 1 USD = 2500 TZS
            'EUR' => 2700.00,  // 1 EUR = 2700 TZS
            'GBP' => 3150.00,  // 1 GBP = 3150 TZS
            'KES' => 18.50,    // 1 KES = 18.50 TZS
            'UGX' => 0.65,     // 1 UGX = 0.65 TZS
            'RWF' => 2.10,     // 1 RWF = 2.10 TZS
            'BIF' => 0.85,     // 1 BIF = 0.85 TZS
            'CDF' => 0.95,     // 1 CDF = 0.95 TZS
            'ZAR' => 135.00,   // 1 ZAR = 135 TZS
            'CNY' => 345.00,   // 1 CNY = 345 TZS
            'JPY' => 16.50,    // 1 JPY = 16.50 TZS
        ];

        if ($fromCurrency === 'TZS') {
            return 1.0;
        }

        if ($toCurrency === 'TZS' && isset($rates[$fromCurrency])) {
            return $rates[$fromCurrency];
        }

        // For other currency pairs, calculate cross rate
        if ($fromCurrency !== 'TZS' && $toCurrency !== 'TZS') {
            $fromRate = $rates[$fromCurrency] ?? 1;
            $toRate = $rates[$toCurrency] ?? 1;
            return $toRate / $fromRate;
        }

        return 1.0;
    }

    /**
     * Get all supported currencies
     */
    public function getSupportedCurrencies()
    {
        return [
            'TZS' => 'Tanzanian Shilling',
            'USD' => 'US Dollar',
            'EUR' => 'Euro',
            'GBP' => 'British Pound',
            'KES' => 'Kenyan Shilling',
            'UGX' => 'Ugandan Shilling',
            'RWF' => 'Rwandan Franc',
            'BIF' => 'Burundian Franc',
            'CDF' => 'Congolese Franc',
            'ZAR' => 'South African Rand',
            'CNY' => 'Chinese Yuan',
            'JPY' => 'Japanese Yen',
        ];
    }

    /**
     * Convert amount between currencies
     */
    public function convertAmount($amount, $fromCurrency, $toCurrency)
    {
        if ($fromCurrency === $toCurrency) {
            return $amount;
        }

        $rate = $this->getExchangeRate($fromCurrency, $toCurrency);
        return $amount * $rate;
    }

    /**
     * Get exchange rate history (for tracking)
     */
    public function getExchangeRateHistory($fromCurrency, $toCurrency, $days = 30)
    {
        $cacheKey = "exchange_rate_history_{$fromCurrency}_{$toCurrency}_{$days}";
        
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        $startDate = now()->subDays($days)->toDateString();
        $endDate = now()->toDateString();

        // Get from database history
        $historyRecords = ExchangeRateHistory::getHistory($fromCurrency, $toCurrency, $startDate, $endDate);
        
        $history = [];
        foreach ($historyRecords as $record) {
            $history[$record->rate_date->format('Y-m-d')] = $record->rate;
        }

        // Fill missing dates with current rate
        for ($i = $days; $i >= 0; $i--) {
            $date = now()->subDays($i)->format('Y-m-d');
            if (!isset($history[$date])) {
                $history[$date] = $this->getExchangeRate($fromCurrency, $toCurrency);
            }
        }

        Cache::put($cacheKey, $history, now()->addHours(6));
        return $history;
    }

    /**
     * Clear exchange rate cache
     */
    public function clearCache()
    {
        $currencies = array_keys($this->getSupportedCurrencies());
        
        foreach ($currencies as $from) {
            foreach ($currencies as $to) {
                if ($from !== $to) {
                    Cache::forget("exchange_rate_{$from}_{$to}");
                    Cache::forget("exchange_rate_history_{$from}_{$to}_30");
                }
            }
        }
    }
}
