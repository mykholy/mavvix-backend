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
   Textarea::make('data.description')->label('الوصف')->disabled()->dehydrated(false),
   Textarea::make('data.brief')->label('وصف الشراكة')->disabled()->dehydrated(false),
   Select::make('status')->label('مرحلة المتابعة')->required()->options([
    'new'=>'جديد','contacted'=>'تم التواصل','qualified'=>'مؤهل','booked'=>'تم الحجز','won'=>'تم البيع','lost'=>'مفقود'
   ]),
   Textarea::make('internal_notes')->label('ملاحظات داخلية')->maxLength(3000)->columnSpanFull()
  ]);
 }
 public static function table(Table $table):Table {
  return $table->defaultSort('created_at','desc')->columns([
    TextColumn::make('id')->label('الرقم')->searchable()->copyable(),
    TextColumn::make('data.name')->label('العميل')->searchable(),
    TextColumn::make('data.phone')->label('الهاتف')->searchable(),
    TextColumn::make('lead_type')->label('النوع')->badge(),
    TextColumn::make('status')->label('الحالة')->badge()->color(fn(string $state):string => match($state){
      'won'=>'success','lost'=>'danger','new'=>'warning',default=>'info'
    }),
    TextColumn::make('created_at')->label('التاريخ')->dateTime('Y-m-d H:i')->sortable()
   ])->filters([SelectFilter::make('status')->options([
    'new'=>'جديد','contacted'=>'تم التواصل','qualified'=>'مؤهل',
    'booked'=>'تم الحجز','won'=>'تم البيع','lost'=>'مفقود'
   ])])->recordActions([EditAction::make()]);
 }
 public static function getPages():array {
  return ['index'=>Pages\ListLeads::route('/'),'edit'=>Pages\EditLead::route('/{record}/edit')];
 }
}
