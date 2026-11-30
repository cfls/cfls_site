<?php

namespace App\Filament\Resources;

use App\Filament\Resources\VideoThemeResource\Pages;
use App\Models\Syllabu;
use App\Models\Theme;
use App\Models\VideoTheme;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;

class VideoThemeResource extends Resource
{
    protected static ?string $model = VideoTheme::class;

    protected static ?string $navigationLabel = 'Vidéo Thèmes';

    protected static ?string $label = 'Vidéo Thème';

    protected static ?string $navigationGroup = 'Syllabus';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('title')
                    ->label('Titre')
                    ->required()
                    ->maxLength(255)
                    ->required()
                    ->live(onBlur: true) // Updates the slug as you type or on blur
                    ->afterStateUpdated(function (callable $set, $state) {
                        $set('slug', Str::slug($state));
                    }),
                Forms\Components\TextInput::make('slug')
                    ->label('Slug')
                    ->required()
                    ->maxLength(255),
                Forms\Components\Select::make('theme_id')
                    ->label('Theme')
                    ->required()
                    ->options(Theme::all()->pluck('title', 'id')->toArray())
                    ->searchable(),
                Forms\Components\Select::make('syllabu_id')
                    ->label('Syllabus')
                    ->required()
                    ->options(Syllabu::all()->pluck('title', 'id')->toArray())
                    ->required()
                    ->searchable(),
                Forms\Components\TextInput::make('url')
                    ->label('Url Cloudinary')
                    ->maxLength(255),
                Forms\Components\Toggle::make('active')
                    ->label('Statut')
                    ->required()
                    ->default(true),
                static::framingSection(),
            ]);
    }

    /**
     * Per-video crop for mis-centred signers. Off by default, so a video keeps
     * the shared framing until an admin adjusts it. The corrected preview only
     * refreshes on « Prévisualiser », so moving X/Y doesn't request a new
     * Cloudinary transformation each time.
     */
    protected static function framingSection(): Forms\Components\Section
    {
        $limit = VideoTheme::CROP_LIMIT;

        return Forms\Components\Section::make('Cadrage de la vidéo')
            ->description('À utiliser uniquement pour les vidéos mal centrées. Les autres gardent leur cadrage actuel.')
            ->collapsible()
            ->schema([
                Forms\Components\Toggle::make('custom_crop')
                    ->label('Ajuster le cadrage')
                    ->default(false)
                    ->live(),
                Forms\Components\Grid::make(3)
                    ->schema([
                        Forms\Components\TextInput::make('crop_x')
                            ->label('Position horizontale (X)')
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('custom_crop'))
                            ->helperText('En pixels. Positif : le cadre se déplace vers la droite ; négatif : vers la gauche.')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->default(0)
                            ->step(10)
                            ->minValue(-$limit)
                            ->maxValue($limit)
                            ->suffix('px')
                            ->dehydratedWhenHidden(),
                        Forms\Components\TextInput::make('crop_y')
                            ->label('Position verticale (Y)')
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('custom_crop'))
                            ->helperText('Sans effet sur les vidéos 16:9 : le cadre 5:4 en occupe déjà toute la hauteur.')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->default(0)
                            ->step(10)
                            ->minValue(-$limit)
                            ->maxValue($limit)
                            ->suffix('px')
                            ->dehydratedWhenHidden(),
                        Forms\Components\TextInput::make('crop_zoom')
                            ->label('Zoom arrière')
                            ->visible(fn (Forms\Get $get): bool => (bool) $get('custom_crop'))
                            ->helperText('En % du cadre 5:4. 100 : sans recul ; plus grand : la personne paraît plus loin.')
                            ->numeric()
                            ->integer()
                            ->required()
                            ->default(VideoTheme::ZOOM_DEFAULT)
                            ->step(5)
                            ->minValue(VideoTheme::ZOOM_MIN)
                            ->maxValue(VideoTheme::ZOOM_MAX)
                            ->suffix('%')
                            ->dehydratedWhenHidden(),
                    ]),
                Forms\Components\Hidden::make('preview_framing')
                    ->dehydrated(false)
                    ->afterStateHydrated(fn (Forms\Set $set, ?VideoTheme $record) => $set('preview_framing', $record?->framing)),
                Forms\Components\Actions::make([
                    Forms\Components\Actions\Action::make('previewFraming')
                        ->label('Prévisualiser la vidéo')
                        ->icon('heroicon-o-play')
                        ->visible(fn (Forms\Get $get): bool => (bool) $get('custom_crop'))
                        ->action(fn (Forms\Get $get, Forms\Set $set, ?VideoTheme $record) => $set(
                            'preview_framing',
                            $record?->publicId() ? VideoTheme::framingFor(
                                (int) max(-$limit, min($limit, (int) $get('crop_x'))),
                                (int) max(-$limit, min($limit, (int) $get('crop_y'))),
                                (int) $get('crop_zoom'),
                                $record->publicId(),
                                $record->sourceWidth(),
                                $record->sourceHeight(),
                            ) : null,
                        )),
                    Forms\Components\Actions\Action::make('resetFraming')
                        ->label('Réinitialiser le cadrage')
                        ->icon('heroicon-o-arrow-uturn-left')
                        ->color('gray')
                        ->action(function (Forms\Set $set): void {
                            $set('custom_crop', false);
                            $set('crop_x', 0);
                            $set('crop_y', 0);
                            $set('crop_zoom', VideoTheme::ZOOM_DEFAULT);
                            $set('preview_framing', null);
                        }),
                ]),
                Forms\Components\Placeholder::make('framingPreview')
                    ->hiddenLabel()
                    ->content(fn (Forms\Get $get, ?VideoTheme $record) => view('filament.forms.video-crop-preview', [
                        'currentUrl' => $record?->signVideoUrl(),
                        'correctedUrl' => $get('custom_crop') && $get('preview_framing')
                            ? $record?->signVideoUrl($get('preview_framing'))
                            : null,
                    ]))
                    ->visibleOn('edit'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('title')
                    ->label('Titre')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('slug')
                    ->label('Slug')
                    ->searchable(),
                Tables\Columns\TextColumn::make('themes.title')
                    ->label('Thème')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('syllabus.title')
                    ->label('Syllabus')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('url')
                    ->label('Url Vidéo')
                    ->limit(40)
                    ->tooltip(fn ($state) => $state)
                    ->copyable()
                    ->copyMessage('URL copiée')
                    ->copyableState(fn ($state) => $state)
                    ->searchable(),
                Tables\Columns\IconColumn::make('active')
                    ->label('Statut')
                    ->boolean()
                    ->sortable(),

            ])
            ->filters([
                Tables\Filters\Filter::make('syllabu_theme')
                    ->form([
                        Forms\Components\Select::make('syllabu_id')
                            ->label('Syllabus')
                            ->options(
                                Syllabu::all()
                                    ->groupBy('ue')
                                    ->map(fn ($group) => $group->pluck('title', 'id'))
                                    ->toArray()
                            )
                            ->live() // 👈 Reactivo: actualiza el select de temas
                            ->afterStateUpdated(fn (Forms\Set $set) => $set('theme_id', null)), // 👈 Reset theme al cambiar syllabus
                        Forms\Components\Select::make('theme_id')
                            ->label('Thème')
                            ->options(
                                fn (Forms\Get $get) => Theme::whereHas('videos', function ($query) use ($get) {
                                    $query->when(
                                        $get('syllabu_id'),
                                        fn ($q, $id) => $q->where('syllabu_id', $id)
                                    );
                                })
                                    ->pluck('title', 'id')
                                    ->toArray()
                            )
                            ->searchable(),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['syllabu_id'] ?? null, fn ($q) => $q->where('syllabu_id', $data['syllabu_id']))
                            ->when($data['theme_id'] ?? null, fn ($q) => $q->where('theme_id', $data['theme_id']));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];

                        if (! empty($data['syllabu_id'])) {
                            $indicators[] = Tables\Filters\Indicator::make(
                                'Syllabus: '.(Syllabu::find($data['syllabu_id'])?->title ?? '')
                            )->removeField('syllabu_id');
                        }

                        if (! empty($data['theme_id'])) {
                            $indicators[] = Tables\Filters\Indicator::make(
                                'Thème: '.(Theme::find($data['theme_id'])?->title ?? '')
                            )->removeField('theme_id');
                        }

                        return $indicators;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVideoThemes::route('/'),
            'create' => Pages\CreateVideoTheme::route('/create'),
            'edit' => Pages\EditVideoTheme::route('/{record}/edit'),
        ];
    }
}
