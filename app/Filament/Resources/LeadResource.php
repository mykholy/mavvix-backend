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
use Filament\Schemas\Components\Section;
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
   Section::make('01 · المتابعة والملاحظات')->description('حدّث مرحلة الفرصة وملاحظات فريق المبيعات فقط.')->schema([
    Select::make('status')->label('مرحلة المتابعة')->required()->options([
     'new'=>'جديد','contacted'=>'تم التواصل','qualified'=>'مؤهل','booked'=>'تم الحجز','won'=>'تم البيع','lost'=>'مفقود'
    ]),
    Textarea::make('internal_notes')->label('ملاحظات داخلية')->maxLength(3000)->rows(4)->columnSpanFull(),
   ])->columnSpanFull(),
   Section::make('02 · بيانات التواصل')->description('البيانات الأصلية للطلب محفوظة للرجوع إليها ولا تُعدّل من هذه الشاشة.')->schema([
    self::readOnly('id','رقم الطلب'),
    self::readOnly('data.name','الاسم'),
    self::readOnly('data.phone','الهاتف')->visible(fn(?Lead $record):bool=>$record?->segment()!=='agency'),
    self::readOnly('data.email','البريد'),
    self::readOnly('data.locale','لغة الطلب'),
    self::readOnly('source','مصدر الاستقبال'),
   ])->columns(2)->columnSpanFull(),
   Section::make('03 · احتياجات العميل')->schema([
    self::readOnly('data.requestedService','الخدمة المطلوبة'),
    self::readOnly('data.businessType','النشاط'),
    self::readOnly('data.budget','الميزانية'),
    self::readOnly('data.startTime','موعد البدء'),
    self::readOnly('data.currentLink','الموقع الحالي'),
    self::readOnly('data.contentReady','جاهزية المحتوى'),
    self::readOnly('data.preferredContact','وسيلة التواصل المفضلة'),
    Textarea::make('data.description')->label('تفاصيل الطلب')->disabled()->dehydrated(false)->rows(6)->columnSpanFull(),
   ])->columns(2)->columnSpanFull()->visible(fn(?Lead $record):bool=>$record?->segment()==='customer'),
   Section::make('03 · طلب المسوق بالعمولة')->description('طلب مراجعة للتعاون؛ لا يعني القبول أو استحقاق عمولة.')->schema([
    self::readOnly('data.preferredContact','وسيلة التواصل المفضلة'),
    Textarea::make('data.description')->label('الخبرة والمنطقة وشبكة العلاقات')->disabled()->dehydrated(false)->rows(7)->columnSpanFull(),
   ])->columns(2)->columnSpanFull()->visible(fn(?Lead $record):bool=>$record?->segment()==='referral'),
   Section::make('03 · تفاصيل الوكالة')->schema([
    self::readOnly('data.agency','اسم الوكالة'),
    self::readOnly('data.website','موقع الوكالة'),
    self::readOnly('data.need','الاحتياج التقني'),
    self::readOnly('data.model','طريقة التعاقد'),
    self::readOnly('data.timeline','موعد البدء'),
    self::readOnly('data.preferredChannel','قناة التواصل المفضلة'),
    Textarea::make('data.brief')->label('وصف الشراكة')->disabled()->dehydrated(false)->rows(6)->columnSpanFull(),
   ])->columns(2)->columnSpanFull()->visible(fn(?Lead $record):bool=>$record?->segment()==='agency'),
   Section::make('04 · مصدر الحملة')->description('بيانات الإسناد المرسلة مع الطلب، وليست إثباتًا لعملية بيع.')->schema([
    self::readOnly('data.attribution.landingPage','صفحة الوصول'),
    self::readOnly('data.attribution.utmSource','UTM Source'),
    self::readOnly('data.attribution.utmMedium','UTM Medium'),
    self::readOnly('data.attribution.utmCampaign','UTM Campaign'),
    self::readOnly('data.attribution.utmContent','UTM Content'),
    self::readOnly('data.attribution.utmTerm','UTM Term'),
   ])->columns(2)->columnSpanFull(),
  ]);
 }
 private static function readOnly(string $path,string $label):TextInput {
  return TextInput::make($path)->label($label)->disabled()->dehydrated(false)->placeholder("—");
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
