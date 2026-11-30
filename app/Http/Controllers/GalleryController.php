<?php

namespace App\Http\Controllers;

use App\Models\Gallery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class GalleryController extends Controller
{
    /**
     * Get the correct route name prefix based on authenticated user role
     */
    private function getRoutePrefix()
    {
        if (auth()->user()->role === 'admin_direktorat') {
            return 'admin';
        } else if (auth()->user()->role === 'admin_hilirisasi') {
            return 'subdirektorat-inovasi.admin_hilirisasi';
        } else if (auth()->user()->role === 'admin_inovasi') {
            return 'subdirektorat-inovasi.admin_inovasi';
        } else if (auth()->user()->role === 'admin_pemeringkatan') {
            return 'admin_pemeringkatan';
        }

        return 'admin';
    }

    /**
     * Sanitize and validate gallery hyperlink to prevent unsafe URL schemes (e.g., javascript:, data:).
     * Returns null if empty, or throws \InvalidArgumentException if the URL is invalid/unsafe.
     */
    private function sanitizeGalleryLink(?string $rawLink): ?string
    {
        if ($rawLink === null) {
            return null;
        }

        $link = trim($rawLink);
        if ($link === '') {
            return null;
        }

        // Reject control characters or dangerous URL schemes anywhere at the start
        if (preg_match('/[\x00-\x1F\x7F]/', $link)) {
            throw new \InvalidArgumentException('Invalid characters in hyperlink.');
        }

        // Allow fragment links (#section) or safe internal relative paths (/path, but not protocol-relative //evil.com)
        if (str_starts_with($link, '#')) {
            return $link;
        }

        if (str_starts_with($link, '/')) {
            if (str_starts_with($link, '//') || str_starts_with($link, '/\\')) {
                throw new \InvalidArgumentException('Protocol-relative URLs are not allowed.');
            }
            return $link;
        }

        // If a scheme is already specified (e.g. "scheme:..."), only permit http:// or https://
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+\-.]*:/', $link)) {
            if (!preg_match('~^https?://~i', $link)) {
                throw new \InvalidArgumentException('Only HTTP/HTTPS or relative links are allowed.');
            }
        } else {
            $link = 'https://' . $link;
        }

        if (!filter_var($link, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException('Please provide a valid URL.');
        }

        return $link;
    }

    public function index()
    {
        $galleries = Gallery::latest()->paginate(10);
        $routePrefix = $this->getRoutePrefix();

        if (auth()->user()->role === 'admin_direktorat') {
            return view('admin.gallery', compact('galleries', 'routePrefix'));
        } else if (auth()->user()->role === 'admin_hilirisasi') {
            return view('subdirektorat-inovasi.admin_hilirisasi.gallery', compact('galleries', 'routePrefix'));
        } else if (auth()->user()->role === 'admin_inovasi') {
            return view('subdirektorat-inovasi.admin_inovasi.gallery', compact('galleries', 'routePrefix'));
        } else if (auth()->user()->role === 'admin_pemeringkatan') {
            return view('admin_pemeringkatan.gallery', compact('galleries', 'routePrefix'));
        }
    }

    public function store(Request $request)
    {
        try {
            // Validate the request (strict MIME & file size limits)
            $request->validate([
                'category' => 'required|in:direktorat,inovasi,pemeringkatan',
                'image' => 'required|file|image|mimes:jpeg,png,jpg,webp|max:10240',
                'link' => 'nullable|string|max:2048',
            ]);

            $link = $this->sanitizeGalleryLink($request->input('link'));

            // Ensure directory exists
            if (!Storage::disk('public')->exists('gallery-images')) {
                Storage::disk('public')->makeDirectory('gallery-images');
            }

            // Check if image exists and is valid
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                $uploadedFile = $request->file('image');
                $safeExtension = $uploadedFile->extension() ?: 'jpg';
                $fileName = time() . '_' . uniqid() . '.' . $safeExtension;
                
                // Add more detailed error handling during upload
                try {
                    $imagePath = $uploadedFile->storeAs(
                        'gallery-images',
                        $fileName,
                        'public'
                    );

                    // Create the gallery record with the image path and optional link
                    $gallery = Gallery::create([
                        'category' => $request->category,
                        'image' => $imagePath,
                        'link' => $link,
                    ]);

                    Log::info('Gallery item created', [
                        'gallery_id' => $gallery->id,
                        'category' => $gallery->category,
                        'image' => $gallery->image,
                        'link' => $gallery->link,
                        'user_id' => auth()->id(),
                        'user_email' => auth()->user()?->email,
                        'user_role' => auth()->user()?->role,
                        'ip' => $request->ip(),
                    ]);

                    $routePrefix = $this->getRoutePrefix();
                    return redirect()->route($routePrefix . '.gallery.index')
                        ->with('success', 'Gallery item successfully saved!');
                } catch (\Exception $uploadEx) {
                    Log::error('Image upload failed: ' . $uploadEx->getMessage());
                    return redirect()->back()
                        ->with('error', 'Image upload failed: ' . $uploadEx->getMessage())
                        ->withInput();
                }
            } else {
                // Handle the case where image upload failed
                Log::error('Image validation failed');
                return redirect()->back()
                    ->with('error', 'Image upload failed. Please ensure the file is valid.')
                    ->withInput();
            }
        } catch (\Exception $e) {
            // Log the error and return with error message
            Log::error('Error storing gallery item: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to add gallery item: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Get gallery item details for editing
     */
    public function getGalleryDetail($id)
    {
        $gallery = Gallery::findOrFail($id);
        return response()->json($gallery);
    }

    public function getCarouselImages()
    {
        $carouselImages = Gallery::latest()->get();
        return response()->json($carouselImages);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        try {
            $gallery = Gallery::findOrFail($id);

            // Validate the request (enforce strict MIME types and 10MB max)
            $validated = $request->validate([
                'category' => 'required|in:direktorat,inovasi,pemeringkatan',
                'image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp|max:10240',
                'link' => 'nullable|string|max:2048',
            ]);

            $link = $this->sanitizeGalleryLink($request->input('link'));

            // Update the category and sanitized link
            $gallery->category = $validated['category'];
            $gallery->link = $link;

            // Handle image update if a new one was uploaded
            if ($request->hasFile('image') && $request->file('image')->isValid()) {
                // Delete old image
                if ($gallery->image && Storage::disk('public')->exists($gallery->image)) {
                    Storage::disk('public')->delete($gallery->image);
                }

                // Store new image using server-detected MIME extension
                $uploadedFile = $request->file('image');
                $safeExtension = $uploadedFile->extension() ?: 'jpg';
                $fileName = time() . '_' . uniqid() . '.' . $safeExtension;
                $imagePath = $uploadedFile->storeAs(
                    'gallery-images',
                    $fileName,
                    'public'
                );

                $gallery->image = $imagePath;
            }

            $gallery->save();

            Log::info('Gallery item updated', [
                'gallery_id' => $gallery->id,
                'category' => $gallery->category,
                'image' => $gallery->image,
                'link' => $gallery->link,
                'user_id' => auth()->id(),
                'user_email' => auth()->user()?->email,
                'user_role' => auth()->user()?->role,
                'ip' => $request->ip(),
            ]);

            $routePrefix = $this->getRoutePrefix();

            if ($request->ajax()) {
                return response()->json(['success' => true, 'message' => 'Gallery item successfully updated!']);
            }

            return redirect()->route($routePrefix . '.gallery.index')
                ->with('success', 'Gallery item successfully updated!');
        } catch (\Exception $e) {
            Log::error('Error updating gallery item: ' . $e->getMessage());

            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Failed to update gallery item: ' . $e->getMessage()]);
            }

            return redirect()->back()
                ->with('error', 'Failed to update gallery item: ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $gallery = Gallery::findOrFail($id);

            // Delete the image file from storage
            if ($gallery->image && Storage::disk('public')->exists($gallery->image)) {
                Storage::disk('public')->delete($gallery->image);
            }

            Log::info('Gallery item deleted', [
                'gallery_id' => $gallery->id,
                'category' => $gallery->category,
                'image' => $gallery->image,
                'user_id' => auth()->id(),
                'user_email' => auth()->user()?->email,
                'user_role' => auth()->user()?->role,
                'ip' => request()->ip(),
            ]);

            // Delete the record
            $gallery->delete();

            $routePrefix = $this->getRoutePrefix();
            return redirect()->route($routePrefix . '.gallery.index')
                ->with('success', 'Gallery item successfully deleted!');
        } catch (\Exception $e) {
            Log::error('Error deleting gallery item: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Failed to delete gallery item: ' . $e->getMessage());
        }
    }
}
