export default interface Product {
  
    id: number;
    title: string;
    category_id: number;
    category: string;
    code: string;
    has_variants: boolean;
    sort: number;
    price: string | null;
    is_active: number;
    image_url: string;
    image_thumb?: unknown;
    suggest_label: string;
    suggest_url: string;
    min: number;
    max: number;
    step: number;
    replaced_code?: unknown;
    price_rule_badge: string | null;
   }
   
