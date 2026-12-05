use std::io::{self, BufRead};
fn main() {
    for line in io::stdin().lock().lines() {
        let line = line.unwrap();
        let v: serde_json::Value = serde_json::from_str(&line).unwrap();
        let original = v["pattern"].as_str().unwrap();
        match regex_syntax::Parser::new().parse(original) {
            Err(e) => println!("{}", serde_json::json!({"valid":false,"error":e.to_string()})),
            Ok(_hir) => {
                let pattern = format!("\\A(?:{})\\z", original);
                match regex::Regex::new(&pattern) {
                    Ok(re) => println!("{}", serde_json::json!({"valid":true,"matches":re.is_match(v["text"].as_str().unwrap())})),
                    Err(e) => println!("{}", serde_json::json!({"valid":false,"error":e.to_string()}))
                }
            }
        }
    }
}
