<?php
namespace App\Filament\Widgets;
use App\Models\Lead;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class LeadStats extends StatsOverviewWidget {
 protected function getStats():array {
  return [
   Stat::make('إجمالي الطلبات',Lead::count()),
   Stat::make('طلبات جديدة',Lead::where('status','new')->count()),
   Stat::make('طلبات آخر 30 يوم',Lead::where('created_at','>=',now()->subDays(30))->count()),
   Stat::make('مبيعات مؤكدة',Lead::where('status','won')->count())
  ];
 }
}
