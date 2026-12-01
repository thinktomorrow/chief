<?php

namespace Thinktomorrow\Chief\Assets\App;

use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Thinktomorrow\AssetLibrary\Application\AddAsset;
use Thinktomorrow\AssetLibrary\Application\CreateAsset;
use Thinktomorrow\AssetLibrary\Application\DetachAsset;
use Thinktomorrow\AssetLibrary\Application\ReplaceMedia;
use Thinktomorrow\AssetLibrary\Application\UpdateAssetData;
use Thinktomorrow\AssetLibrary\Application\UpdateAssociatedAssetData;
use Thinktomorrow\AssetLibrary\Asset;
use Thinktomorrow\AssetLibrary\AssetContract;
use Thinktomorrow\Chief\Shared\ModelReferences\ModelReference;

class FileApplication
{
    private UpdateAssociatedAssetData $updateAssociatedAssetData;

    private CreateAsset $createAsset;

    private ReplaceMedia $replaceMedia;

    private UpdateAssetData $updateAssetData;

    public function __construct(UpdateAssociatedAssetData $updateAssociatedAssetData, UpdateAssetData $updateAssetData, CreateAsset $createAsset, ReplaceMedia $replaceMedia)
    {
        $this->updateAssociatedAssetData = $updateAssociatedAssetData;
        $this->createAsset = $createAsset;
        $this->replaceMedia = $replaceMedia;
        $this->updateAssetData = $updateAssetData;
    }

    /**
     * Update the asset data associated with a specified model.
     */
    public function updateAssociatedAssetData(string $modelReference, string $fieldKey, string $locale, string $assetId, array $values, array $associatedFieldKeys): void
    {
        $model = ModelReference::fromString($modelReference)->instance();

        // Split model specific values and generic ones
        $modelValues = Arr::only($values, $associatedFieldKeys);
        $genericValues = Arr::except($values, $associatedFieldKeys);

        if (count($modelValues) > 0) {
            $this->updateAssociatedAssetData->handle(
                $model,
                $assetId,
                $fieldKey,
                $locale,
                $modelValues
            );
        }

        if (count($genericValues) > 0) {
            $this->updateAssetData($assetId, $genericValues);
        }
    }

    /**
     * Update the generic asset data.
     */
    public function updateAssetData(string $assetId, array $values): void
    {
        $this->updateAssetData->handle($assetId, $values);
    }

    public function updateFileName(string $assetId, string $basename): void
    {
        $model = Asset::find($assetId)->getFirstMedia();

        // Strip extension should the user has entered extension
        $basename = basename($basename, '.'.$model->extension);

        $model->file_name = $basename.'.'.$model->extension;
        $model->save();
    }

    public function replaceMedia(string $assetId, UploadedFile $uploadedFile): void
    {
        /** @var Asset $existingAsset */
        $existingAsset = Asset::find($assetId);

        $newAsset = $this->createAsset
            ->uploadedFile($uploadedFile)
            ->save();

        $this->replaceMediaWithAsset($existingAsset, $newAsset);
    }

    public function replaceMediaFromPath(string $assetId, string $path, string $filename): void
    {
        /** @var Asset $existingAsset */
        $existingAsset = Asset::find($assetId);

        $newAsset = $this->createAsset
            ->path($path)
            ->filename($filename)
            ->save();

        $this->replaceMediaWithAsset($existingAsset, $newAsset);
    }

    private function replaceMediaWithAsset(Asset $existingAsset, AssetContract $newAsset): void
    {
        $this->replaceMedia->handle($existingAsset->getFirstMedia(), $newAsset->getFirstMedia());

        $existingAsset->touch('updated_at');

        $newAsset->delete();
    }

    public function replaceMediaByUrl(string $assetId, string $url): void
    {
        /** @var Asset $existingAsset */
        $existingAsset = Asset::find($assetId);

        $newAsset = $this->createAsset
            ->url($url)
            ->save();

        $this->replaceMedia->handle($existingAsset->getFirstMedia(), $newAsset->getFirstMedia());

        $existingAsset->touch('updated_at');

        $newAsset->delete();
    }

    /**
     * Detaches the asset. This basically means that for the given model
     * the asset is duplicated as an isolated Asset.
     */
    public function isolateAsset(string $modelReference, string $fieldKey, string $locale, string $assetId): AssetContract
    {
        $model = ModelReference::fromString($modelReference)->instance();
        $existingAsset = $model->assets($fieldKey)->firstWhere(fn ($asset) => $asset->id == $assetId && $asset->pivot->locale == $locale);

        $newAsset = $this->createAsset
            ->path($existingAsset->getPath())
            ->save($existingAsset->getFirstMedia()->disk, $existingAsset->asset_type);

        $newAsset->data = $existingAsset->data;
        $newAsset->save();

        app(DetachAsset::class)->handle($model, $fieldKey, $locale, [$assetId]);
        app(AddAsset::class)->handle($model, $newAsset, $fieldKey, $locale, $existingAsset->pivot->order, $existingAsset->pivot->data ?? []);

        return $model->fresh()->assets($fieldKey)->firstWhere(fn ($asset) => $asset->id == $newAsset->id && $asset->pivot->locale == $locale);
    }
}
