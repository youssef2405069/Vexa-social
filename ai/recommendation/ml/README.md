# Recommendation - ML part

This folder is for the machine-learning side (for example Python + scikit-learn).

How it connects to the website:

1. Export the interactions from MySQL: `likes`, `comments`, `follows`, `post_hashtags`.
2. Train / run your model (for example: content-based on hashtags + sections, or collaborative filtering on likes).
3. Write the result into the `recommendations` table: `(user_id, post_id, score)`.
4. Nothing else changes. `ai/recommendation/recommender.php` already reads that table
   and shows the posts on the home page. If the table is empty it uses the simple version.

Keep the training scripts, notebooks and the dataset description in this folder
so the doctor can see the ML work.
