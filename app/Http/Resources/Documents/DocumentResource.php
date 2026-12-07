<?php

namespace App\Http\Resources\Documents;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DocumentResource extends JsonResource
{
    public function toArray(Request $request): array { return ['id'=>$this->id,'title'=>$this->title,'description'=>$this->description,'visibility'=>$this->visibility,'status'=>$this->status,'category'=>new DocumentCategoryResource($this->whenLoaded('category')),'creator'=>$this->whenLoaded('creator',fn()=> $this->creator ? ['id'=>$this->creator->id,'username'=>$this->creator->username] : null),'latest_version'=>$this->whenLoaded('latestVersion',fn()=> $this->latestVersion ? ['id'=>$this->latestVersion->id,'version_number'=>$this->latestVersion->version_number,'original_name'=>$this->latestVersion->original_name,'mime_type'=>$this->latestVersion->mime_type,'file_size'=>$this->latestVersion->file_size,'created_at'=>$this->latestVersion->created_at] : null),'versions'=>$this->whenLoaded('versions',fn()=> $this->versions->map(fn($version)=>['id'=>$version->id,'version_number'=>$version->version_number,'original_name'=>$version->original_name,'mime_type'=>$version->mime_type,'file_size'=>$version->file_size,'uploader'=>$version->uploader ? ['id'=>$version->uploader->id,'username'=>$version->uploader->username] : null,'created_at'=>$version->created_at])),'versions_count'=>$this->whenCounted('versions'),'created_at'=>$this->created_at,'updated_at'=>$this->updated_at]; }
}
