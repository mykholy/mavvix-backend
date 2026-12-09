<?php
namespace App\Filament\Resources;
use App\Filament\Resources\LeadResource\Pages;
use App\Models\Lead;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
class LeadResource extends Resource {
 protected static ?string $model=Lead::class;
 protected static ?string $navigationLabel='الطلبات والعملاء';
 protected static ?string $modelLabel='طلب';
 protected static ?string $pluralModelLabel='الطلبات';
 protected static string|\BackedEnum|null $navigationIcon='heroicon-o-inbox-stack';
 protected static ?int $navigationSort=1;
 public static function form(Schema $schema):Schema {
  return $schema->components([
   TextInput::make('id')->label('رقم الطلب')->disabled()->dehydrated(false),
   TextInput::make('data.name')->label('الاسم')->disabled()->dehydrated(false),
   TextInput::make('data.phone')->label('الهاتف')->disabled()->dehydrated(false),
   TextInput::make('data.email')->label('البريد')->disabled()->dehydrated(false),
   TextInput::make('data.requestedService')->label('الخدمة المطلوبة')->disabled()->dehydrated(false),
   TextInput::make('data.businessType')->label('النشاط')->disabled()->dehydrated(false),
   TextInput::make('data.budget')->label('الميزانية')->disabled()->dehydrated(false),
   TextInput::make('data.startTime')->label('موعد البدء')->disabled()->dehydrated(false),
   Textarea::make('data.description')->label('الوصف')->disabled()->dehydrated(false),
   Textarea::make('data.brief')->label('وصف الشراكة')->disabled()->dehydrated(false),
   Select::make('status')->label('مرحلة المتابعة')->required()->options([
    'new'=>'جديد','contacted'=>'تم التواصل','qualified'=>'مؤهل','booked'=>'تم الحجز','won'=>'تم البيع','lost'=>'مفقود'
   ]),
   Textarea::make('internal_notes')->label('ملاحظات داخلية')->maxLength(3000)->columnSpanFull()
  ]);
 }
 public static function table(Table $table):Table {
  return $table->stackedOnMobile()->defaultSort('created_at','desc')->columns([
    TextColumn::make('data.name')->label('العميل')->searchable()->wrap(),
    TextColumn::make('data.phone')->label('الهاتف')->searchable(),
    TextColumn::make('segment')->label('نوع الفرصة')->state(fn(Lead $record):string=>$record->segment())->badge()
     ->formatStateUsing(fn(string $state):string=>match($state){'agency'=>'وكالة','referral'=>'مسوق بالعمولة',default=>'عميل خدمات'})
     ->color(fn(string $state):string=>match($state){'agency'=>'info','referral'=>'warning',default=>'success'}),
    TextColumn::make('data.requestedService')->label('الخدمة المطلوبة')->limit(36)->placeholder('—')->toggleable(),
    TextColumn::make('data.email')->label('البريد')->limit(28)->toggleable(isToggledHiddenByDefault:true),
    TextColumn::make('status')->label('الحالة')->badge()->formatStateUsing(fn(string $state):string=>match($state){'new'=>'جديد','contacted'=>'تم التواصل','qualified'=>'مؤهل','booked'=>'تم الحجز','won'=>'تم الاتفاق','lost'=>'مفقود',default=>$state})->color(fn(string $state):string => match($state){
      'won'=>'success','lost'=>'danger','new'=>'warning',default=>'info'
    }),
    TextColumn::make('created_at')->label('التاريخ')->dateTime('Y-m-d H:i')->sortable(),
    TextColumn::make('id')->label('رقم الطلب')->searchable()->copyable()->limit(12)->tooltip(fn(Lead $record):string=>$record->id)->toggleable(isToggledHiddenByDefault:true)
   ])->filters([SelectFilter::make('kind')->label('نوع الفرصة')->options([
    'customer'=>'عملاء الخدمات','referral'=>'مسوقون بالعمولة','agency'=>'شركاء الوكالات'
   ])->query(fn(Builder $query,array $data):Builder=>filled($data['value']??null)?$query->segment($data['value']):$query),
   SelectFilter::make('status')->label('مرحلة المتابعة')->options([
    'new'=>'جديد','contacted'=>'تم التواصل','qualified'=>'مؤهل',
    'booked'=>'تم الحجز','won'=>'تم البيع','lost'=>'مفقود'
   ])])->recordActions([EditAction::make()]);
 }
 public static function getPages():array {
  return ['index'=>Pages\ListLeads::route('/'),'edit'=>Pages\EditLead::route('/{record}/edit')];
 }
}
