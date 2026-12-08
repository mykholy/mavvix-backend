<?php
namespace App\Filament\Widgets;
use App\Filament\Resources\LeadResource;
use App\Models\Lead;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
class LeadStats extends StatsOverviewWidget {
 protected function getStats():array {
  return [
   Stat::make('عملاء الخدمات',Lead::query()->segment('customer')->count())
    ->description('استفسارات الخدمات المسجلة')->descriptionIcon('heroicon-m-users')->color('primary')
    ->url(LeadResource::getUrl('index',['tableFilters'=>['kind'=>['value'=>'customer']]])),
   Stat::make('مسوقون بالعمولة',Lead::query()->segment('referral')->count())
    ->description('طلبات الانضمام وليست عمولات مستحقة')->descriptionIcon('heroicon-m-user-plus')->color('warning')
    ->url(LeadResource::getUrl('index',['tableFilters'=>['kind'=>['value'=>'referral']]])),
   Stat::make('شركاء الوكالات',Lead::query()->segment('agency')->count())
    ->description('استفسارات التعاون بين الشركات')->descriptionIcon('heroicon-m-building-office')->color('info')
    ->url(LeadResource::getUrl('index',['tableFilters'=>['kind'=>['value'=>'agency']]])),
   Stat::make('عملاء جدد',Lead::query()->segment('customer')->where('status','new')->count())
    ->description('تحتاج متابعة فريق المبيعات')->descriptionIcon('heroicon-m-inbox')->color('warning')
    ->url(LeadResource::getUrl('index',['tableFilters'=>['kind'=>['value'=>'customer'],'status'=>['value'=>'new']]])),
   Stat::make('عملاء مؤهلون',Lead::query()->segment('customer')->where('status','qualified')->count())
    ->description('فرص قيد المتابعة')->descriptionIcon('heroicon-m-check-badge')->color('primary')
    ->url(LeadResource::getUrl('index',['tableFilters'=>['kind'=>['value'=>'customer'],'status'=>['value'=>'qualified']]])),
   Stat::make('عملاء تم الاتفاق معهم',Lead::query()->segment('customer')->where('status','won')->count())
    ->description('حالة الطلب فقط؛ ليست إيرادات محصلة')->descriptionIcon('heroicon-m-check-circle')->color('success')
    ->url(LeadResource::getUrl('index',['tableFilters'=>['kind'=>['value'=>'customer'],'status'=>['value'=>'won']]])),
  ];
 }
}
