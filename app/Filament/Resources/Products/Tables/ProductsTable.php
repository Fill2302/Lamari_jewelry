<?php

namespace App\Filament\Resources\Products\Tables;

use App\Models\AttributeValue;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('category.name')
                    ->label('Категорія')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Товар')
                    ->searchable(),
                TextColumn::make('article')
                    ->label('Артикул')
                    ->getStateUsing(fn ($record): string => $record->variants
                        ->pluck('sku')
                        ->map(fn (string $sku): string => preg_replace('/-\d+$/', '', $sku))
                        ->unique()
                        ->implode(', '))
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query
                        ->whereHas('variants', fn (Builder $variants): Builder => $variants
                            ->where('sku', 'like', "%{$search}%"))),
                SelectColumn::make('payment_destination')
                    ->label('ФОП оплати')
                    ->options([
                        'unassigned' => 'Не визначено',
                        'mono' => 'ФОП-2 — ФОП Попова Владислава Ігорівна',
                        'privat' => 'ФОП-3 — ФОП Грущенко Аліна Денисівна',
                    ]),
                TextInputColumn::make('catalog_position')
                    ->label('Місце в каталозі')
                    ->type('number')
                    ->rules(['required', 'integer', 'min:1'])
                    ->sortable(),
                TextInputColumn::make('category_position')
                    ->label('Місце в категорії')
                    ->type('number')
                    ->rules(['required', 'integer', 'min:1'])
                    ->sortable(),
                TextColumn::make('slug')
                    ->searchable(),
                TextColumn::make('material')
                    ->searchable(),
                ImageColumn::make('image_url'),
                TextColumn::make('seo_title')
                    ->searchable(),
                TextColumn::make('seo_description')
                    ->searchable(),
                IconColumn::make('is_active')
                    ->boolean(),
                IconColumn::make('virtual_try_on_enabled')
                    ->label('AI-примірка')
                    ->boolean(),
                TextColumn::make('virtual_try_on_type')
                    ->label('Тип примірки')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'necklace' => 'Кольє',
                        'earrings' => 'Сережки',
                        'bracelet' => 'Браслет',
                        'set_2' => 'Кольє + сережки',
                        'set_3' => 'Кольє + сережки + браслет',
                        default => '—',
                    }),
                TextColumn::make('published_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('catalog_position')
            ->paginationPageOptions([5, 10, 25, 50, 100])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Категорія / підкатегорія')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('payment_destination')
                    ->label('ФОП оплати')
                    ->options([
                        'unassigned' => 'Не визначено',
                        'mono' => 'ФОП-2 — ФОП Попова Владислава Ігорівна',
                        'privat' => 'ФОП-3 — ФОП Грущенко Аліна Денисівна',
                    ]),
                SelectFilter::make('attribute_value_id')
                    ->label('Характеристика товару')
                    ->options(fn (): array => AttributeValue::query()
                        ->with('attribute:id,name')
                        ->where('is_active', true)
                        ->orderBy('attribute_id')
                        ->orderBy('position')
                        ->get()
                        ->mapWithKeys(fn (AttributeValue $value): array => [
                            $value->id => ($value->attribute?->name ? $value->attribute->name.' — ' : '').$value->value,
                        ])->all())
                    ->query(fn (Builder $query, array $data): Builder => $query->when(
                        $data['value'] ?? null,
                        fn (Builder $query, $value): Builder => $query->whereHas(
                            'attributeValues',
                            fn (Builder $values): Builder => $values->whereKey($value),
                        ),
                    ))
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    BulkAction::make('setPaymentDestination')
                        ->label('Змінити ФОП оплати')
                        ->schema([
                            Select::make('payment_destination')
                                ->label('ФОП для онлайн-оплати')
                                ->options([
                                    'unassigned' => 'Ще не визначено',
                                    'mono' => 'ФОП-2 — ФОП Попова Владислава Ігорівна',
                                    'privat' => 'ФОП-3 — ФОП Грущенко Аліна Денисівна',
                                ])
                                ->required(),
                        ])
                        ->action(fn (Collection $records, array $data) => $records->each->update([
                            'payment_destination' => $data['payment_destination'],
                        ]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('enableVirtualTryOn')
                        ->label('Увімкнути AI-примірку')
                        ->icon('heroicon-o-sparkles')
                        ->schema([
                            Select::make('virtual_try_on_type')
                                ->label('Тип примірки для вибраних товарів')
                                ->options([
                                    'necklace' => 'Кольє — на шиї',
                                    'earrings' => 'Сережки — на вухах',
                                    'bracelet' => 'Браслет — на зап’ясті',
                                    'set_2' => 'Комплект: кольє + сережки',
                                    'set_3' => 'Комплект: кольє + сережки + браслет',
                                ])
                                ->required(),
                        ])
                        ->requiresConfirmation()
                        ->modalDescription('AI-примірка буде ввімкнена для всіх вибраних товарів. Фото й характеристики кожного виробу сайт передаватиме автоматично.')
                        ->action(fn (Collection $records, array $data) => $records->each->update([
                            'virtual_try_on_enabled' => true,
                            'virtual_try_on_type' => $data['virtual_try_on_type'],
                        ]))
                        ->deselectRecordsAfterCompletion(),
                    BulkAction::make('disableVirtualTryOn')
                        ->label('Вимкнути AI-примірку')
                        ->icon('heroicon-o-no-symbol')
                        ->color('gray')
                        ->requiresConfirmation()
                        ->action(fn (Collection $records) => $records->each->update([
                            'virtual_try_on_enabled' => false,
                        ]))
                        ->deselectRecordsAfterCompletion(),
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
