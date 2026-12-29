<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Services\ProductThumbnail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProductController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'stock' => ['required', 'integer', 'min:0', 'max:1000000'],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'remove_images' => ['nullable', 'array'],
            'remove_images.*' => ['integer'],
        ];
    }

    public function index(Request $request)
    {
        $products = Product::with('category', 'images')
            ->when($request->query('search'), fn ($q, $s) => $q->where('name', 'like', "%{$s}%"))
            ->when($request->query('status') === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()->paginate(10)->withQueryString();

        $categories = Category::orderBy('name')->get();

        return view('admin.products.index', compact('products', 'categories'));
    }

    public function updateCategory(Request $request, Product $product)
    {
        $data = $request->validate([
            'category_id' => ['present', 'nullable', 'integer', 'exists:categories,id'],
        ]);

        $product->update(['category_id' => $data['category_id']]);

        if ($request->expectsJson()) {
            $product->load('category');

            return response()->json([
                'message' => 'Category saved.',
                'category_active' => $product->category?->is_active,
            ]);
        }

        return back()->with('success', 'Category updated for '.$product->name.'.');
    }

    public function create()
    {
        return view('admin.products.form', ['product' => new Product(['is_active' => true]), 'categories' => Category::orderBy('name')->get()]);
    }

    public function generateDetails(Request $request)
    {
        $data = $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $apiKey = config('services.openai.key');
        if (! $apiKey) {
            return response()->json(['message' => 'AI product drafting is not configured. Add OPENAI_API_KEY to the server .env file.'], 503);
        }

        $photo = $data['photo'];
        $imageData = 'data:'.$photo->getMimeType().';base64,'.base64_encode(file_get_contents($photo->getRealPath()));

        try {
            $response = Http::withToken($apiKey)
                ->acceptJson()
                ->timeout(45)
                ->post('https://api.openai.com/v1/responses', [
                    'model' => config('services.openai.model'),
                    'store' => false,
                    'max_output_tokens' => 600,
                    'input' => [
                        [
                            'role' => 'system',
                            'content' => 'Write polished, customer-facing ecommerce copy from a product photo. Make the short description sound like natural storefront marketing copy: concise, clear, and focused on what the product is and its practical value. Do not narrate the photo or mention the label, packaging, or what the label says (for example, never write “the label lists” or “as shown on the bottle”). Use visible or legible product facts only; never invent ingredients, size, quantity, certifications, health benefits, origin, or performance claims. Mention intended settings only when they read naturally as a useful customer benefit. If details are uncertain, keep the copy general. Return plain text descriptions without markdown.',
                        ],
                        [
                            'role' => 'user',
                            'content' => [
                                ['type' => 'input_text', 'text' => 'Identify the product and draft a product name, a customer-facing short description under 255 characters, and a fuller customer-facing product description. Write as copy that could appear directly on an online store product page, not as an image analysis or report. Do not refer to the photo, label, or packaging. Do not make up facts.'],
                                ['type' => 'input_image', 'image_url' => $imageData, 'detail' => 'high'],
                            ],
                        ],
                    ],
                    'text' => [
                        'format' => [
                            'type' => 'json_schema',
                            'name' => 'product_details',
                            'strict' => true,
                            'schema' => [
                                'type' => 'object',
                                'properties' => [
                                    'name' => ['type' => 'string'],
                                    'short_description' => ['type' => 'string'],
                                    'description' => ['type' => 'string'],
                                ],
                                'required' => ['name', 'short_description', 'description'],
                                'additionalProperties' => false,
                            ],
                        ],
                    ],
                ]);
        } catch (\Illuminate\Http\Client\ConnectionException $exception) {
            Log::warning('OpenAI product draft request could not connect.', ['message' => $exception->getMessage()]);

            return response()->json(['message' => 'Could not reach the AI service. Please try again.'], 502);
        }

        if (! $response->successful()) {
            $providerCode = $response->json('error.code');
            $providerType = $response->json('error.type');
            Log::warning('OpenAI product draft request failed.', [
                'status' => $response->status(),
                'code' => $providerCode,
                'type' => $providerType,
                'request_id' => $response->header('x-request-id'),
            ]);

            $quotaCodes = [
                'credit_balance_exhausted', 'insufficient_quota', 'usage_limit_exceeded',
                'organization_spend_limit_exceeded', 'project_spend_limit_exceeded',
                'api_key_spend_limit_exceeded', 'organization_usage_limit_exceeded',
            ];
            if ($response->status() === 429 && in_array($providerCode, $quotaCodes, true)) {
                return response()->json(['message' => 'OpenAI API billing or a usage limit is blocking requests. Check the API project’s billing, usage, and spend limits.'], 502);
            }
            if ($response->status() === 429 && in_array($providerCode, ['rate_limit_exceeded', 'slow_down'], true)) {
                return response()->json(['message' => 'The AI service is receiving requests too quickly. Wait briefly, then try again.'], 429);
            }
            if ($response->status() === 401) {
                return response()->json(['message' => 'The OpenAI API key was rejected. Replace it with a valid key in the server .env file.'], 502);
            }

            return response()->json(['message' => 'The AI service could not draft this product (HTTP '.$response->status().'). Check the API key, project access, and model configuration.'], 502);
        }

        $text = null;
        foreach ($response->json('output', []) as $output) {
            if (($output['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ($output['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'output_text') {
                    $text = $content['text'] ?? null;
                    break 2;
                }
            }
        }
        $details = is_string($text) ? json_decode($text, true) : null;

        if (! is_array($details)
            || ! is_string($details['name'] ?? null)
            || ! is_string($details['short_description'] ?? null)
            || ! is_string($details['description'] ?? null)) {
            return response()->json(['message' => 'The AI returned an incomplete draft. Please try another photo.'], 502);
        }

        return response()->json([
            'name' => mb_substr(trim($details['name']), 0, 150),
            'short_description' => mb_substr(trim($details['short_description']), 0, 255),
            'description' => mb_substr(trim($details['description']), 0, 5000),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());

        $product = Product::create([
            'category_id' => $data['category_id'] ?? null,
            'name' => $data['name'],
            'slug' => Product::makeSlug($data['name']),
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'],
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        $this->saveImages($product, $request);

        return redirect()->route('admin.products.index')->with('success', 'Product added.');
    }

    public function edit(Product $product)
    {
        $product->load('images');
        return view('admin.products.form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product)
    {
        $data = $request->validate($this->rules());

        $product->update([
            'category_id' => $data['category_id'] ?? null,
            'name' => $data['name'],
            'slug' => $product->name === $data['name'] ? $product->slug : Product::makeSlug($data['name'], $product->id),
            'short_description' => $data['short_description'] ?? null,
            'description' => $data['description'] ?? null,
            'price' => $data['price'],
            'stock' => $data['stock'],
            'is_active' => $request->boolean('is_active'),
            'is_featured' => $request->boolean('is_featured'),
        ]);

        foreach ($product->images()->whereIn('id', $data['remove_images'] ?? [])->get() as $img) {
            Storage::disk('public')->delete($img->path);
            Storage::disk('public')->delete(ProductThumbnail::path(basename($img->path)));
            $img->delete();
        }

        $this->saveImages($product, $request);

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        foreach ($product->images as $img) {
            Storage::disk('public')->delete($img->path);
            Storage::disk('public')->delete(ProductThumbnail::path(basename($img->path)));
        }
        $product->delete(); // images rows cascade; order history keeps its name/price snapshot

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    private function saveImages(Product $product, Request $request): void
    {
        foreach ($request->file('images', []) as $file) {
            $path = $this->storeOptimizedWebp($file->getRealPath());
            $product->images()->save(new ProductImage(['path' => $path]));
        }
    }

    private function storeOptimizedWebp(string $sourcePath): string
    {
        if (! function_exists('imagewebp')) {
            throw new \RuntimeException('The GD extension with WebP support is required to save product images.');
        }

        $source = @imagecreatefromstring(file_get_contents($sourcePath));
        if (! $source) {
            throw new \RuntimeException('The uploaded product image could not be processed.');
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $maxDimension = 1600;
        $scale = min(1, $maxDimension / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);

        imagealphablending($target, false);
        imagesavealpha($target, true);
        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
        imagefill($target, 0, 0, $transparent);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);

        ob_start();
        $encoded = imagewebp($target, null, 82);
        $contents = ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        if (! $encoded || $contents === false || $contents === '') {
            throw new \RuntimeException('The uploaded product image could not be converted to WebP.');
        }

        $path = 'products/'.Str::uuid().'.webp';
        if (! Storage::disk('public')->put($path, $contents)) {
            throw new \RuntimeException('The converted product image could not be stored.');
        }

        return $path;
    }
}
